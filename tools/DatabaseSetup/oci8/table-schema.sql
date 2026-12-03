-- Oracle Databases
-- Standard format for the unit testing 
-- All drivers must have the same table and column structure
-- so that all tests run the same way
-- but this is native inserts so the column types may differ across databases

ALTER SESSION SET NLS_DATE_FORMAT='YYYY-MM-DD';

DROP VIEW IF EXISTS testtable_1_view;
-- insertion_table will be built by createTable tests
DROP TABLE IF EXISTS insertion_table;
DROP TABLE IF EXISTS insertion_table_renamed;

DROP SEQUENCE IF EXISTS seq_test_1;
DROP SEQUENCE IF EXISTS seq_test_2;
DROP SEQUENCE IF EXISTS unittest_genid_no;

-- CREATE SEQUENCE unittest_genid_no START 50;
CREATE SEQUENCE seq_test_1 START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE seq_test_2 START WITH 1 INCREMENT BY 1;


DROP TABLE IF EXISTS dictionary_change_test_table;
DROP TABLE IF EXISTS date_columns_test;

DROP TABLE IF EXISTS testtable_3;
-- Must drop testtable_2 before testtable_1 because of foreign key constraints
DROP TABLE IF EXISTS testtable_2;
DROP TABLE IF EXISTS testtable_1;
-- This table will be built by XMLschema tests
DROP TABLE IF EXISTS xml_schema_test;
DROP INDEX IF EXISTS integer_field_index;
DROP INDEX IF EXISTS droppable_index;


-- These sequences are used to auto-increment the primary keys
DROP SEQUENCE IF EXISTS testtable_1_seq;
DROP SEQUENCE IF EXISTS testtable_2_seq;
DROP SEQUENCE IF EXISTS testtable_3_seq;

DROP SEQUENCE IF EXISTS table_name_seq;
DROP SEQUENCE IF EXISTS SEQ_XML_SCHEMA_TEST;

DROP TRIGGER IF EXISTS testtable_1_t;
DROP TRIGGER IF EXISTS testtable_2_t;
DROP TRIGGER IF EXISTS testtable_3_t;

DROP TRIGGER IF EXISTS table_name_t;
-- Testtable_1 is used to test the basic functionality of the meta functions
-- It has a variety of data types but contains no data
CREATE TABLE testtable_1 (
	id INTEGER NOT NULL,
    varchar_field VARCHAR(20),
    datetime_field TIMESTAMP,
    date_field DATE,
    integer_field SMALLINT NOT NULL,
    decimal_field NUMBER(12,2),
    boolean_field NUMBER(1,0),
    empty_field VARCHAR(240) DEFAULT '',
    number_run_field SMALLINT NOT NULL,
    blob_field BLOB,
    PRIMARY KEY(id,integer_field)
);
CREATE	UNIQUE INDEX vdx1 ON testtable_1 (varchar_field);
CREATE	UNIQUE INDEX vdx2 ON testtable_1 (integer_field,date_field);
CREATE	UNIQUE INDEX vdx3 ON testtable_1 (number_run_field);


CREATE SEQUENCE testtable_1_seq
    INCREMENT BY 1
    START WITH 1;

-- This statement has an extraneous ; at end to force 
-- the procedure to be created in Oracle. It will be stripped
-- by the schema loader
CREATE OR REPLACE TRIGGER testable_1_t BEFORE insert ON testtable_1 FOR EACH ROW WHEN (NEW.id IS NULL OR NEW.id=0) BEGIN select testtable_1_seq.nextval into :new.id from dual; END; ;

CREATE VIEW testtable_1_view AS 
	SELECT id,varchar_field
	FROM testtable_1
	WHERE varchar_field IS NOT NULL;

-- Testtable_3 is loaded with data for testing the cache and sql functions

CREATE TABLE testtable_3 (
    id INTEGER NOT NULL,
    varchar_field VARCHAR(20),
    datetime_field TIMESTAMP,
    date_field DATE,
    integer_field SMALLINT NOT NULL,
    decimal_field NUMBER(12,2),
    boolean_field NUMBER(1,0) DEFAULT 1,
    empty_field VARCHAR(240) DEFAULT '',
    number_run_field SMALLINT NOT NULL,
    blob_field BLOB
);

CREATE	UNIQUE INDEX vdx31 ON testtable_3 (varchar_field);
CREATE	UNIQUE INDEX vdx33 ON testtable_3 (number_run_field);

CREATE SEQUENCE testtable_3_seq
    INCREMENT BY 1
    START WITH 1;

-- This needs trailing " ;" to trigger the procedure load function
CREATE OR REPLACE TRIGGER testable_3_t BEFORE insert ON testtable_3 FOR EACH ROW WHEN (NEW.id IS NULL OR NEW.id=0) BEGIN select testtable_3_seq.nextval into :new.id from dual; END; ;

-- DROP TABLE IF EXISTS no_column_table;

-- CREATE TABLE no_column_table;

-- Acts as a test for manipulation of date variables
DROP SEQUENCE IF EXISTS date_columns_test_seq;
DROP TABLE IF EXISTS date_columns_test;


CREATE TABLE date_columns_test (
	id INTEGER NOT NULL,
	datetime_field TIMESTAMP,
	date_field DATE,
	sqldate_test_field TIMESTAMP,
	offsetdate_test_field TIMESTAMP
	
);

