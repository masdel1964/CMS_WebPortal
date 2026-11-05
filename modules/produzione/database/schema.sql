-- Schema del solo modulo Produzione; eseguito in transazione dal gestore moduli.
CREATE EXTENSION IF NOT EXISTS btree_gist WITH SCHEMA public;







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



CREATE SEQUENCE public."PRD_area_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_area_id_seq" OWNED BY public."PRD_area".id;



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



CREATE SEQUENCE public."PRD_state_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_state_id_seq" OWNED BY public."PRD_state".id;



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



CREATE SEQUENCE public."PRD_work_center_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_work_center_id_seq" OWNED BY public."PRD_work_center".id;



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



CREATE SEQUENCE public."PRD_work_unit_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_work_unit_id_seq" OWNED BY public."PRD_work_unit".id;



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



CREATE SEQUENCE public."PRD_work_unit_schedule_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_work_unit_schedule_id_seq" OWNED BY public."PRD_work_unit_schedule".id;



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



CREATE SEQUENCE public."PRD_work_unit_state_id_seq"
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;



ALTER SEQUENCE public."PRD_work_unit_state_id_seq" OWNED BY public."PRD_work_unit_state".id;



ALTER TABLE ONLY public."PRD_area" ALTER COLUMN id SET DEFAULT nextval('public."PRD_area_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_state" ALTER COLUMN id SET DEFAULT nextval('public."PRD_state_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_work_center" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_center_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_work_unit" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_work_unit_schedule" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_schedule_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_work_unit_state" ALTER COLUMN id SET DEFAULT nextval('public."PRD_work_unit_state_id_seq"'::regclass);



ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT "PRD_area_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_state"
    ADD CONSTRAINT "PRD_state_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT "PRD_work_center_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT "PRD_work_unit_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT "PRD_work_unit_schedule_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT "PRD_work_unit_state_pkey" PRIMARY KEY (id);



ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT prd_area_site_id_code_unique UNIQUE (site_id, code);



ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_schedule_machine_no_overlap EXCLUDE USING gist (work_unit_id WITH =, weekday WITH =, tstzrange(valid_from, valid_to, '[)'::text) WITH &&) WHERE ((NOT use_standard_schedule));



ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_schedule_standard_no_overlap EXCLUDE USING gist (weekday WITH =, tstzrange(valid_from, valid_to, '[)'::text) WITH &&) WHERE (use_standard_schedule);



ALTER TABLE ONLY public."PRD_state"
    ADD CONSTRAINT prd_state_code_unique UNIQUE (code);



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_unit_state_no_overlap EXCLUDE USING gist (work_unit_id WITH =, tstzrange(started_at, ended_at, '[)'::text) WITH &&);



ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_area_id_code_unique UNIQUE (area_id, code);



ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_id_area_unique UNIQUE (id, area_id);



ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_code_unique UNIQUE (code);



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_source_event_id_unique UNIQUE (source_event_id);



CREATE UNIQUE INDEX prd_schedule_machine_active_day ON public."PRD_work_unit_schedule" USING btree (work_unit_id, weekday) WHERE ((NOT use_standard_schedule) AND (valid_to IS NULL));



CREATE UNIQUE INDEX prd_schedule_standard_active_day ON public."PRD_work_unit_schedule" USING btree (weekday) WHERE (use_standard_schedule AND (valid_to IS NULL));



CREATE UNIQUE INDEX prd_unit_state_one_open ON public."PRD_work_unit_state" USING btree (work_unit_id) WHERE (ended_at IS NULL);



CREATE INDEX prd_work_unit_area_id_index ON public."PRD_work_unit" USING btree (area_id);



CREATE INDEX prd_work_unit_is_connected_index ON public."PRD_work_unit" USING btree (is_connected);



CREATE INDEX prd_work_unit_schedule_work_unit_id_weekday_index ON public."PRD_work_unit_schedule" USING btree (work_unit_id, weekday);



CREATE INDEX prd_work_unit_state_area_id_started_at_index ON public."PRD_work_unit_state" USING btree (area_id, started_at);



CREATE INDEX prd_work_unit_state_work_unit_id_started_at_index ON public."PRD_work_unit_state" USING btree (work_unit_id, started_at);



CREATE INDEX prd_work_unit_work_center_id_index ON public."PRD_work_unit" USING btree (work_center_id);



ALTER TABLE ONLY public."PRD_area"
    ADD CONSTRAINT prd_area_site_id_foreign FOREIGN KEY (site_id) REFERENCES public.sites(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_center"
    ADD CONSTRAINT prd_work_center_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit"
    ADD CONSTRAINT prd_work_unit_center_area_foreign FOREIGN KEY (work_center_id, area_id) REFERENCES public."PRD_work_center"(id, area_id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit_schedule"
    ADD CONSTRAINT prd_work_unit_schedule_work_unit_id_foreign FOREIGN KEY (work_unit_id) REFERENCES public."PRD_work_unit"(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_area_id_foreign FOREIGN KEY (area_id) REFERENCES public."PRD_area"(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_state_id_foreign FOREIGN KEY (state_id) REFERENCES public."PRD_state"(id) ON DELETE RESTRICT;



ALTER TABLE ONLY public."PRD_work_unit_state"
    ADD CONSTRAINT prd_work_unit_state_work_unit_id_foreign FOREIGN KEY (work_unit_id) REFERENCES public."PRD_work_unit"(id) ON DELETE RESTRICT;
