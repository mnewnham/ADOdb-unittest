-- Standard format for the unit testing
-- All drivers must have the same table and column structure
-- so that all tests run the same way
-- but this is native inserts so the column types may differ across databases

-- insertion_table will be built by createTable tests
DROP TABLE IF EXISTS insert_auto;
DROP TABLE IF EXISTS insert_manual;
DROP TABLE IF EXISTS insertion_table;
DROP TABLE IF EXISTS insertion_table_renamed;

DROP SEQUENCE IF EXISTS seq_test_1;
DROP SEQUENCE IF EXISTS seq_test_2;
DROP SEQUENCE IF EXISTS unittest_genid_no;

CREATE SEQUENCE seq_test_1 START WITH 1 INCREMENT BY 1;
CREATE SEQUENCE seq_test_2 START WITH 1 INCREMENT BY 1;

DROP TABLE IF EXISTS testtable_3;

DROP INDEX IF EXISTS integer_field_index ON xml_schema_test ;


DROP VIEW IF EXISTS testtable_1_view;
DROP TABLE IF EXISTS testtable_1;
-- This table will be built by XMLschema tests
DROP TABLE IF EXISTS xml_schema_test;

DROP SEQUENCE IF EXISTS unittest_seq;

-- Testtable_1 is used to test the basic functionality of the meta functions
-- It has a variety of data types but contains no data
CREATE TABLE testtable_1 (
	id INTEGER IDENTITY(1,1),
	varchar_field VARCHAR(20),
	datetime_field DATETIME,
	date_field DATE,
	integer_field INTEGER DEFAULT 0,
	decimal_field DECIMAL(12,2) DEFAULT 0,
	boolean_field BIT DEFAULT 0,
	empty_field VARCHAR(240) DEFAULT '',
	number_run_field BIGINT DEFAULT 0,
	blob_field VARBINARY(MAX),
	PRIMARY KEY(id, integer_field)
);

CREATE	UNIQUE INDEX vdx1 ON testtable_1 (varchar_field);
CREATE	UNIQUE INDEX vdx2 ON testtable_1 (integer_field,date_field);
CREATE	UNIQUE INDEX vdx3 ON testtable_1 (number_run_field);
-- CREATE	UNIQUE INDEX tt1pk ON testtable_1 (id,integer_field);

-- Simple View onto testtable 1
CREATE VIEW testtable_1_view AS 
	SELECT id,varchar_field
	FROM testtable_1
	WHERE varchar_field IS NOT NULL;


CREATE TABLE testtable_3 (
	id INTEGER IDENTITY(1,1) PRIMARY KEY,
	varchar_field VARCHAR(20),
	datetime_field DATETIME,
	date_field DATE,
	integer_field INTEGER DEFAULT 0,
	decimal_field DECIMAL(12,2) DEFAULT 0,
	boolean_field BIT DEFAULT 0,
	empty_field VARCHAR(240) DEFAULT '',
	number_run_field BIGINT DEFAULT 0,
	blob_field VARBINARY(MAX)
);
CREATE UNIQUE INDEX vdx31 ON testtable_3 (varchar_field);
CREATE UNIQUE INDEX vdx33 ON testtable_3 (number_run_field);

-- Acts as a test for manipulation of date variables
DROP TABLE IF EXISTS date_columns_test;

CREATE TABLE date_columns_test (
	id BIGINT,
	datetime_field DATETIME,
	date_field DATE,
	sqldate_test_field DATETIME,
	offsetdate_test_field DATETIME,
	PRIMARY KEY(id)
	
);

DROP TABLE IF EXISTS no_column_table;

CREATE TABLE no_column_table;