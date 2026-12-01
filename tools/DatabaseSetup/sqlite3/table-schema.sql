--- Standard format for the unit testing
-- All drivers must have the same table and column structure
-- so that all tests run the same way
-- but this is native inserts so the column types may differ across databases
DROP VIEW IF EXISTS testtable_1_view;

-- insertion_table will be built by createTable tests
DROP TABLE IF EXISTS insertion_table;
DROP TABLE IF EXISTS insertion_table_renamed;

DROP TABLE IF EXISTS testtable_3;


DROP TABLE IF EXISTS testtable_1;
-- This table will be built by XMLschema tests
DROP TABLE IF EXISTS xml_schema_test;

-- Acting as a sequence
DROP TABLE IF EXISTS unittest_seq;

DROP TABLE IF EXISTS autoexecute;

DROP TABLE IF EXISTS date_columns_test;

-- Testtable_1 is used to test the basic functionality of the meta functions
-- It has a variety of data types but contains no data
CREATE TABLE testtable_1 (
	id INTEGER,
	varchar_field VARCHAR(20),
	datetime_field DATETIME,
	date_field DATE,
	integer_field INT(2) DEFAULT 0,
	decimal_field decimal(12.2) DEFAULT 0,
	boolean_field BOOLEAN DEFAULT 0,
	empty_field VARCHAR(240) DEFAULT '',
	number_run_field INT(4) DEFAULT 0,
	blob_field BLOB,
	PRIMARY KEY(id, integer_field)
);
CREATE	UNIQUE INDEX vdx1 ON testtable_1 (varchar_field);
CREATE	UNIQUE INDEX vdx2 ON testtable_1 (integer_field,date_field);
CREATE UNIQUE INDEX vdx3 ON testtable_1 (number_run_field);

CREATE VIEW testtable_1_view AS 
	SELECT id,varchar_field
	FROM testtable_1
	WHERE varchar_field IS NOT NULL;

-- Testtable_3 is loaded with data for testing the cache and sql functions

CREATE TABLE testtable_3 (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	varchar_field VARCHAR(20),
	datetime_field DATETIME,
	date_field DATE,
	integer_field INT(2) DEFAULT 0,
	decimal_field decimal(12.2) DEFAULT 0,
	boolean_field BOOLEAN DEFAULT 0,
	empty_field VARCHAR(240) DEFAULT '',
	number_run_field INT(4) DEFAULT 0,
	blob_field BLOB
);
CREATE	UNIQUE INDEX vdx31 ON testtable_3 (varchar_field);
CREATE UNIQUE INDEX vdx33 ON testtable_3 (number_run_field);

CREATE TABLE date_columns_test (
	id INTEGER PRIMARY KEY,
	datetime_field DATETIME,
	date_field DATE,
	sqldate_test_field DATETIME,
	offsetdate_test_field DATETIME
);

DROP TABLE IF EXISTS blob_storage_table;

CREATE TABLE blob_storage_table (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	integer_field INT(2) DEFAULT 0,
	blob_field BLOB,
	clob_field TEXT,
	varchar_field VARCHAR(20)
);

DROP TABLE IF EXISTS autoexecute;

CREATE TABLE autoexecute (
	id INTEGER PRIMARY KEY AUTOINCREMENT,
	varchar_field VARCHAR(20),
	date_field DATE,
	integer_field INT(2) DEFAULT 0,
	decimal_field decimal(12.2) DEFAULT 0,
	empty_field VARCHAR(240) DEFAULT '',
	number_run_field INT(4) DEFAULT 0,
	decimal_eval_field decimal(12,4) DEFAULT 5,
	varchar_eval_field VARCHAR(20)
);



DROP TABLE IF EXISTS no_column_table;

CREATE TABLE no_column_table;