-- Schema Produzione del portale - PostgreSQL 16
-- Generato dalla struttura effettiva il 5 novembre 2026.
-- Prerequisiti: tabella public.sites con id bigint PRIMARY KEY (o UNIQUE).
-- Eseguire con un ruolo autorizzato a creare tabelle e l'estensione btree_gist.
-- Le tabelle PRD_* devono essere assenti: non vengono eliminate o sovrascritte.
-- Include sequenze, valori predefiniti, chiavi, indici e vincoli.
-- Non include dati, credenziali, menu, migrazioni Laravel o configurazioni scanner.
-- I nomi PRD_* sono case-sensitive: mantenere le virgolette doppie.
-- Esempio: psql -X -v ON_ERROR_STOP=1 -d nome_database -f crea_tabelle_PRD.sql
-- Non sostituisce le migrazioni per un'installazione Laravel gestita da artisan.

BEGIN;
CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;
--
-- PostgreSQL database dump
--


-- Dumped from database version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)
-- Dumped by pg_dump version 16.15 (Ubuntu 16.15-0ubuntu0.24.04.1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: PRD_area; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_area" (
    id bigint NOT NULL,
    site_id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(150) NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: PRD_area_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_area_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_area_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_area_id_seq" OWNED BY public."PRD_area".id;


--
-- Name: PRD_state; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_state" (
    id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(100) NOT NULL,
    description text,
    color character varying(7),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT prd_state_color_check CHECK (((color IS NULL) OR ((color)::text ~ '^#[0-9A-Fa-f]{6}$'::text)))
);


--
-- Name: PRD_state_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_state_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_state_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_state_id_seq" OWNED BY public."PRD_state".id;


--
-- Name: PRD_work_center; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_work_center" (
    id bigint NOT NULL,
    area_id bigint NOT NULL,
    code character varying(50) NOT NULL,
    name character varying(150) NOT NULL,
    description text,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);


--
-- Name: PRD_work_center_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_work_center_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_work_center_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_work_center_id_seq" OWNED BY public."PRD_work_center".id;


--
-- Name: PRD_work_unit; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_work_unit" (
    id bigint NOT NULL,
    area_id bigint NOT NULL,
    work_center_id bigint,
    code character varying(50) NOT NULL,
    name character varying(150) NOT NULL,
    description text,
    manufacturer character varying(150),
    model character varying(150),
    serial_number character varying(100),
    commissioned_on date,
    decommissioned_on date,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    is_connected boolean DEFAULT false NOT NULL,
    use_standard_schedule boolean DEFAULT true NOT NULL,
    CONSTRAINT prd_work_unit_service_dates_check CHECK ((decommissioned_on >= commissioned_on))
);


--
-- Name: PRD_work_unit_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_work_unit_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_work_unit_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_work_unit_id_seq" OWNED BY public."PRD_work_unit".id;


--
-- Name: PRD_work_unit_schedule; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_work_unit_schedule" (
    id bigint NOT NULL,
    use_standard_schedule boolean DEFAULT false NOT NULL,
    work_unit_id bigint,
    weekday smallint NOT NULL,
    available_hours numeric(5,2) NOT NULL,
    valid_from timestamp(6) with time zone NOT NULL,
    valid_to timestamp(6) with time zone,
    description text,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    CONSTRAINT prd_schedule_hours_check CHECK (((available_hours >= (0)::numeric) AND (available_hours <= (24)::numeric))),
    CONSTRAINT prd_schedule_target_check CHECK (((use_standard_schedule AND (work_unit_id IS NULL)) OR ((NOT use_standard_schedule) AND (work_unit_id IS NOT NULL)))),
    CONSTRAINT prd_schedule_validity_check CHECK (((valid_to IS NULL) OR (valid_to > valid_from))),
    CONSTRAINT prd_schedule_weekday_check CHECK (((weekday >= 1) AND (weekday <= 7)))
);


--
-- Name: PRD_work_unit_schedule_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_work_unit_schedule_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_work_unit_schedule_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_work_unit_schedule_id_seq" OWNED BY public."PRD_work_unit_schedule".id;


--
-- Name: PRD_work_unit_state; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public."PRD_work_unit_state" (
    id bigint NOT NULL,
    work_unit_id bigint NOT NULL,
    state_id bigint NOT NULL,
    area_id bigint NOT NULL,
    started_at timestamp(0) with time zone NOT NULL,
    ended_at timestamp(0) with time zone,
    last_observed_at timestamp(0) with time zone NOT NULL,
    source character varying(20) NOT NULL,
    quality character varying(20) NOT NULL,
    is_simulated boolean DEFAULT false NOT NULL,
    source_event_id uuid,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone,
    year smallint GENERATED ALWAYS AS ((EXTRACT(year FROM (started_at AT TIME ZONE 'Europe/Rome'::text)))::smallint) STORED,
    month smallint GENERATED ALWAYS AS ((EXTRACT(month FROM (started_at AT TIME ZONE 'Europe/Rome'::text)))::smallint) STORED,
    week smallint GENERATED ALWAYS AS ((EXTRACT(week FROM (started_at AT TIME ZONE 'Europe/Rome'::text)))::smallint) STORED,
    CONSTRAINT prd_unit_state_dates_check CHECK (((ended_at IS NULL) OR (ended_at > started_at))),
    CONSTRAINT prd_unit_state_observation_check CHECK (((last_observed_at >= started_at) AND ((ended_at IS NULL) OR (last_observed_at <= ended_at)))),
    CONSTRAINT prd_unit_state_quality_check CHECK (((quality)::text = ANY ((ARRAY['DIRECT'::character varying, 'ESTIMATED'::character varying, 'MISSING'::character varying, 'SIMULATED'::character varying])::text[]))),
    CONSTRAINT prd_unit_state_simulation_check CHECK (((is_simulated = ((source)::text = 'SIMULATION'::text)) AND (is_simulated = ((quality)::text = 'SIMULATED'::text)))),
    CONSTRAINT prd_unit_state_source_check CHECK (((source)::text = ANY ((ARRAY['DRIVER'::character varying, 'MANUAL'::character varying, 'SYSTEM'::character varying, 'SIMULATION'::character varying])::text[])))
);


--
-- Name: PRD_work_unit_state_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public."PRD_work_unit_state_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: PRD_work_unit_state_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public."PRD_work_unit_state_id_seq" OWNED BY public."PRD_work_unit_state".id;


--
-- Name: PRD_area id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_area" ALTER COLUMN id SET DEFAULT nextval('public."PRD_area_id_seq"'::regclass);


--
-- Name: PRD_state id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_state" ALTER COLUMN id SET DEFAULT nextval('public."PRD_state_id_seq"'::regclass);


--
-- Name: PRD_work_center id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_center" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_center_id_seq"'::regclass);


--
-- Name: PRD_work_unit id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_id_seq"'::regclass);


--
-- Name: PRD_work_unit_schedule id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_schedule" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_schedule_id_seq"'::regclass);


--
-- Name: PRD_work_unit_state id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_state_id_seq"'::regclass);


--
-- Name: PRD_area PRD_area_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT "PRD_area_pkey" PRIMARY KEY (id);


--
-- Name: PRD_state PRD_state_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_state"
    ADD CONSTRAINT "PRD_state_pkey" PRIMARY KEY (id);


--
-- Name: PRD_work_center PRD_work_center_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT "PRD_work_center_pkey" PRIMARY KEY (id);


--
-- Name: PRD_work_unit PRD_work_unit_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT "PRD_work_unit_pkey" PRIMARY KEY (id);


--
-- Name: PRD_work_unit_schedule PRD_work_unit_schedule_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT "PRD_work_unit_schedule_pkey" PRIMARY KEY (id);


--
-- Name: PRD_work_unit_state PRD_work_unit_state_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT "PRD_work_unit_state_pkey" PRIMARY KEY (id);


--
-- Name: PRD_area prd_area_site_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT prd_area_site_id_code_unique UNIQUE (site_id, code);


--
-- Name: PRD_work_unit_schedule prd_schedule_machine_no_overlap; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_schedule_machine_no_overlap EXCLUDE USING gist (work_unit_id WITH =, weekday WITH =, tstzrange(valid_from, valid_to, '[)'::text) WITH &&) WHERE ((NOT use_standard_schedule));


--
-- Name: PRD_work_unit_schedule prd_schedule_standard_no_overlap; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_schedule_standard_no_overlap EXCLUDE USING gist (weekday WITH =, tstzrange(valid_from, valid_to, '[)'::text) WITH &&) WHERE (use_standard_schedule);


--
-- Name: PRD_state prd_state_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_state"
    ADD CONSTRAINT prd_state_code_unique UNIQUE (code);


--
-- Name: PRD_work_unit_state prd_unit_state_no_overlap; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_unit_state_no_overlap EXCLUDE USING gist (work_unit_id WITH =, tstzrange(started_at, ended_at, '[)'::text) WITH &&);


--
-- Name: PRD_work_center prd_work_center_area_id_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_area_id_code_unique UNIQUE (area_id, code);


--
-- Name: PRD_work_center prd_work_center_id_area_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_id_area_unique UNIQUE (id, area_id);


--
-- Name: PRD_work_unit prd_work_unit_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_code_unique UNIQUE (code);


--
-- Name: PRD_work_unit_state prd_work_unit_state_source_event_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_source_event_id_unique UNIQUE (source_event_id);


--
-- Name: prd_schedule_machine_active_day; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX prd_schedule_machine_active_day ON public."PRD_work_unit_schedule" USING btree (work_unit_id, weekday) WHERE ((NOT use_standard_schedule) AND (valid_to IS NULL));


--
-- Name: prd_schedule_standard_active_day; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX prd_schedule_standard_active_day ON public."PRD_work_unit_schedule" USING btree (weekday) WHERE (use_standard_schedule AND (valid_to IS NULL));


--
-- Name: prd_unit_state_one_open; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX prd_unit_state_one_open ON public."PRD_work_unit_state" USING btree (work_unit_id) WHERE (ended_at IS NULL);


--
-- Name: prd_work_unit_area_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_area_id_index ON public."PRD_work_unit" USING btree (area_id);


--
-- Name: prd_work_unit_is_connected_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_is_connected_index ON public."PRD_work_unit" USING btree (is_connected);


--
-- Name: prd_work_unit_schedule_work_unit_id_weekday_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_schedule_work_unit_id_weekday_index ON public."PRD_work_unit_schedule" USING btree (work_unit_id, weekday);


--
-- Name: prd_work_unit_state_area_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_state_area_id_started_at_index ON public."PRD_work_unit_state" USING btree (area_id, started_at);


--
-- Name: prd_work_unit_state_work_unit_id_started_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_state_work_unit_id_started_at_index ON public."PRD_work_unit_state" USING btree (work_unit_id, started_at);


--
-- Name: prd_work_unit_work_center_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX prd_work_unit_work_center_id_index ON public."PRD_work_unit" USING btree (work_center_id);


--
-- Name: PRD_area prd_area_site_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT prd_area_site_id_foreign FOREIGN KEY (site_id) REFERENCES public.sites(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_center prd_work_center_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit prd_work_unit_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit prd_work_unit_center_area_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_center_area_foreign FOREIGN KEY (work_center_id, area_id) REFERENCES public."PRD_work_center"(id, area_id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit_schedule prd_work_unit_schedule_work_unit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_work_unit_schedule_work_unit_id_foreign FOREIGN KEY (work_unit_id) REFERENCES public."PRD_work_unit"(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit_state prd_work_unit_state_area_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit_state prd_work_unit_state_state_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_state_id_foreign FOREIGN KEY (state_id) REFERENCES public."PRD_state"(id) ON DELETE RESTRICT;


--
-- Name: PRD_work_unit_state prd_work_unit_state_work_unit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_work_unit_id_foreign FOREIGN KEY (work_unit_id) REFERENCES public."PRD_work_unit"(id) ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--



COMMIT;
