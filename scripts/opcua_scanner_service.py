#!/usr/bin/env python3
"""Scanner OPC-UA headless per Dashboard Machines."""

import argparse
import asyncio
import json
import logging
import os
import signal
from datetime import datetime, timezone
from pathlib import Path

from asyncua import Client as AsyncClient
from cryptography.hazmat.primitives.serialization import load_pem_public_key
from opcua import Client as LegacyClient
from opcua import ua
from opcua.crypto import security_policies


# Associa i modelli di macchina ai nodi OPC UA e al client compatibile.
PROFILES = {
    "juaristi": {
        "client": "juaristi",
        "nodes": {
            "ready": "ns=2;s=/Bag/State/readyActive",
            "running": "ns=2;s=/Hmi/MachiningTimeRecording",
            "mode": "ns=2;s=/Bag/State/opMode",
            "program": "ns=2;s=/Channel/ProgramPointer/workPandProgName",
            "cycle_time": None, "good_pieces": None, "target_pieces": None,
            "alarm_active": "ns=2;s=/Channel/State/acAlarmStat",
            "process_current": "ns=2;s=/Channel/State/acIpoState",
        },
    },
    "blm": {
        "client": "asyncua",
        "nodes": {
            "machine_status": "ns=4;s=MachineStatus(0)",
            "program": "ns=4;s=JobName(1)",
            "cycle_time": "ns=4;s=CurrentCycle",
            "good_pieces": None, "target_pieces": None,
            "alarm_active": "ns=4;s=AlarmCode(0)",
            "process_current": "ns=4;s=MachineStatus(0)",
        },
    },
    "piegatubi_blm": {
        "client": "asyncua",
        "nodes": {
            "ready": "ns=4;s=eWonOn",
            "machine_status": "ns=4;s=MachineStatus(0)",
            "machine_status_detail": "ns=4;s=MachineStatus(1)",
            "emergency_state": "ns=4;s=EmergencyState",
            "mode": "ns=4;s=OperativeModeCN",
            "program": "ns=4;s=JobName(0)",
            "part_name": "ns=4;s=PartName(0)",
            "current_cycle": "ns=4;s=CurrentCycle",
            "cycle_time": "ns=4;s=PartLastDuration(0)",
            "good_pieces": "ns=4;s=PartDone(0)",
            "target_pieces": "ns=4;s=PartToDo(0)",
            "discarded_pieces": "ns=4;s=PartDiscarded(0)",
            "total_pieces": "ns=4;s=TotalPiecesCounter",
            "alarm_active": "ns=4;s=NumOfAlarms",
            "alarm_code": "ns=4;s=AlarmCode(0)",
            "message_count": "ns=4;s=NumOfMessages",
            "message_code": "ns=4;s=MessageCode(0)",
            "use_hours": "ns=4;s=UseHourCount",
            "drive_enabled_hours": "ns=4;s=DriveEnabledHourCount",
            "switch_on_duration": "ns=4;s=SwitchOnDuration",
            "process_current": "ns=4;s=MachineStatus(0)",
        },
    },
    "saldatura": {
        "client": "asyncua",
        "nodes": {
            "ready": "ns=2;s=Tags.PLC_S71200/DB50_HMI/robotStReady",
            "running": "ns=2;s=Tags.PLC_S71200/DB50_HMI/robotStRunning",
            "mode": "ns=2;s=Tags.PLC_S71200/DB50_HMI/robotStOPMode",
            "program": None,
            "cycle_time": "ns=2;s=Tags.PLC_S71200/DB50_HMI/tempoCicloUltimoP1",
            "good_pieces": None, "target_pieces": None, "alarm_active": None,
            "process_current": "ns=2;s=Tags.PLC_S71200/DB50_HMI/robotStRunning",
        },
    },
}


# Adatta la cifratura delle credenziali al server Juaristi.
class JuaristiClient(LegacyClient):
    public_key_path = None

    # Cifra la password usando la chiave pubblica del server e il nonce ricevuto.
    def _encrypt_password(self, password, policy_uri):
        public_key = load_pem_public_key(Path(self.public_key_path).read_bytes())
        payload = password.encode("utf8")
        if self._server_nonce is not None:
            payload += self._server_nonce
        return security_policies.encrypt_asymmetric(
            public_key, ua.ua_binary.Primitives.Bytes.pack(payload), policy_uri
        )


# Sceglie il profilo OPC UA dal nome della macchina.
def profile_for(name):
    value = name.lower()
    if "juaristi" in value:
        return PROFILES["juaristi"]
    if "piegatubi" in value and "blm" in value:
        return PROFILES["piegatubi_blm"]
    if "blm" in value or "laser" in value:
        return PROFILES["blm"]
    if "saldatura" in value or "sa1305" in value:
        return PROFILES["saldatura"]
    return {"client": "asyncua", "nodes": {}}


# Uniforma i valori assenti e le stringhe vuote della configurazione.
def optional(value):
    if value is None:
        return None
    value = str(value).strip()
    return None if not value or value.lower() in {"none", "null", "<none>", "<null>"} else value


# Valida la configurazione e prepara endpoint, credenziali e nodi da leggere.
def load_config(path):
    data = json.loads(path.read_text(encoding="utf-8-sig"))
    records = data.get("machines", data) if isinstance(data, dict) else data
    if not isinstance(records, list):
        raise ValueError("La configurazione deve contenere una lista 'machines'.")

    machines = []
    for record in records:
        name, ip = optional(record.get("name")), optional(record.get("ip"))
        port = int(record.get("port") or 0)
        if not name or not ip or not port:
            raise ValueError("Ogni macchina deve avere name, ip e port.")
        profile = profile_for(name)
        machines.append({
            "name": name, "plant": optional(record.get("plant")),
            "department": optional(record.get("department")),
            "endpoint": f"opc.tcp://{ip}:{port}",
            "username": optional(record.get("username")),
            "password": optional(record.get("password")),
            "client": profile["client"], "nodes": profile["nodes"],
        })
    return machines


# Converte i valori restituiti dal server in dati serializzabili JSON.
def json_value(value):
    return value if isinstance(value, (str, int, float, bool)) or value is None else str(value)


# Traduce i segnali disponibili nello stato sintetico della macchina.
def machine_state(values):
    if values.get("ready") in (False, 0, "0"):
        return "Spenta"
    if values.get("running") in (True, 1, "1"):
        return "Lavorazione"
    if values.get("current_cycle") not in (None, -1, "-1"):
        return "Lavorazione"
    if values.get("machine_status") in (3, 4, "3", "4"):
        return "Lavorazione"
    if values.get("ready") in (True, 1, "1") or values.get("machine_status") is not None:
        return "Accesa"
    return "Spenta"


# Legge i nodi con il client asincrono e registra gli errori per singolo valore.
async def read_async(machine):
    values, errors = {}, {}
    client = AsyncClient(machine["endpoint"], timeout=4)
    if machine["username"]:
        client.set_user(machine["username"])
    if machine["password"]:
        client.set_password(machine["password"])
    async with client:
        for key, node_id in machine["nodes"].items():
            if node_id is None:
                values[key] = None
                continue
            try:
                values[key] = await asyncio.wait_for(client.get_node(node_id).read_value(), timeout=4)
            except Exception as exc:
                values[key] = None
                errors[key] = f"{type(exc).__name__}: {exc}"
    return values, errors


# Legge le macchine Juaristi con il client dedicato e chiude la connessione.
def read_legacy(machine, public_key):
    values, errors = {}, {}
    JuaristiClient.public_key_path = public_key
    client = JuaristiClient(machine["endpoint"], timeout=4)
    if machine["username"]:
        client.set_user(machine["username"])
    if machine["password"]:
        client.set_password(machine["password"])
    try:
        client.connect()
        for key, node_id in machine["nodes"].items():
            if node_id is None:
                values[key] = None
                continue
            try:
                values[key] = client.get_node(node_id).get_value()
            except Exception as exc:
                values[key] = None
                errors[key] = f"{type(exc).__name__}: {exc}"
    finally:
        try:
            client.disconnect()
        except Exception:
            pass
    return values, errors


# Normalizza letture ed errori in una risposta uniforme per la dashboard.
async def poll(machine, public_key):
    result = {
        "machine": {"name": machine["name"], "plant": machine["plant"],
                    "department": machine["department"], "state": "Spenta", "program": None},
        "production": {"producedPieces": None, "targetPieces": None, "cycleTime": None},
        "alarm": {"active": False}, "process": {"current": None},
        "connection": {"state": "offline", "endpoint": machine["endpoint"],
                       "lastUpdate": datetime.now(timezone.utc).isoformat()},
        "raw": {}, "errors": {},
    }
    try:
        if machine["client"] == "juaristi":
            if not public_key.is_file():
                raise FileNotFoundError(f"Chiave Juaristi assente: {public_key}")
            values, errors = await asyncio.to_thread(read_legacy, machine, public_key)
        else:
            values, errors = await read_async(machine)
        result["connection"]["state"] = "online"
        result["machine"]["state"] = machine_state(values)
        result["machine"]["program"] = json_value(values.get("program"))
        result["production"]["producedPieces"] = json_value(values.get("good_pieces"))
        result["production"]["targetPieces"] = json_value(values.get("target_pieces"))
        result["production"]["cycleTime"] = json_value(values.get("cycle_time"))
        result["alarm"]["active"] = values.get("alarm_active") not in (None, "", 0, "0", False)
        result["process"]["current"] = json_value(values.get("process_current"))
        result["raw"] = {key: json_value(value) for key, value in values.items()}
        result["errors"] = errors
    except Exception as exc:
        result["errors"]["connection"] = f"{type(exc).__name__}: {exc}"
    return result


# Scrive lo stato su un file temporaneo e lo sostituisce atomicamente.
def atomic_write(path, data):
    path.parent.mkdir(parents=True, exist_ok=True)
    temporary = path.with_suffix(path.suffix + ".tmp")
    temporary.write_text(json.dumps(data, indent=2, ensure_ascii=False), encoding="utf-8")
    # La directory privata limita l'accesso a deploy e web server; il file deve
    # restare leggibile da Apache anche quando il servizio non può fare chgrp.
    os.chmod(temporary, 0o644)
    temporary.replace(path)


# Interroga le macchine in parallelo e gestisce scansione singola o periodica.
async def scan(config, output, public_key, interval, once=False):
    machines = load_config(config)
    stop = asyncio.Event()
    loop = asyncio.get_running_loop()
    for signum in (signal.SIGINT, signal.SIGTERM):
        loop.add_signal_handler(signum, stop.set)

    while not stop.is_set():
        started = loop.time()
        results = await asyncio.gather(*(poll(machine, public_key) for machine in machines))
        snapshot = {
            "generated_at": datetime.now(timezone.utc).isoformat(),
            "interval_seconds": interval,
            "source_config": config.name,
            "machines": results,
        }
        atomic_write(output, snapshot)
        online = sum(item["connection"]["state"] == "online" for item in results)
        logging.info("Scansione completata: %d/%d macchine online", online, len(results))
        if once:
            return
        try:
            await asyncio.wait_for(stop.wait(), timeout=max(0.1, interval - (loop.time() - started)))
        except asyncio.TimeoutError:
            pass


# Legge gli argomenti da terminale e avvia lo scanner.
def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--config", type=Path, required=True)
    parser.add_argument("--output", type=Path, required=True)
    parser.add_argument("--public-key", type=Path, required=True)
    parser.add_argument("--interval", type=int, default=30)
    parser.add_argument("--once", action="store_true")
    args = parser.parse_args()
    if args.interval < 5:
        parser.error("L'intervallo minimo è 5 secondi.")
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(message)s")
    logging.getLogger("asyncua").setLevel(logging.WARNING)
    logging.getLogger("opcua").setLevel(logging.WARNING)
    asyncio.run(scan(args.config, args.output, args.public_key, args.interval, args.once))


if __name__ == "__main__":
    main()
