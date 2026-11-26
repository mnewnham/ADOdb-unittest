<?php

$coreController = sprintf(
    '%s/DriverControl/CoreControl.inc',
    $GLOBALS['unitTestToolsDirectory']
);
require_once $coreController;

class DriverControl extends \CoreControl
{
/**
     * The way in which the driver retrieves the fields in
     * FETCH_BOTH mode. Most drivers return the columns as
     * NUM,ASSOC,NUM,ASSOC. But others may return
     * ASSOC,NUM,ASSOC,NUM
     *
     * @var integer
     */
    public int $fetchBothManner = 1;


    /**
     * What the qstr process should return as a quoted string
     *
     * @var string
     */
    public string $qStrExpectedResult = "Famed author James O''Sullivan";

    /**
     * Does the driver support renaming a table
     *
     * @var boolean
     */
    public bool $supportsRenameTable = false;

     /**
     * Does the driver support the IF EXISTS statement
     *
     * @var boolean
     */
    public bool $supportsDropIfExists = false;

     /**
     * Do updates to the data dictionary require transactional scope
     *
     * @var boolean
     */
    //public bool $dictionaryRequireTransactions = false;


    /**
     * Do updates to comments require transactional scope
     *
     * @var boolean
     */
    //public bool $commentsRequireTransactions = false;

    /**
     * A wrapper to allow the execution of date statements
     *
     * @var string
     */
    public $dateMethodExecutor = 'SELECT %s AS result FROM RDB$DATABASE';

    /**
     * How to obtain the entire contents of the date_field
     *
     * @var string
     */
    public string $dateField = "SUBSTRING(date_field, FROM 1 FOR 10)";

    /**
     * How to obtain the entire contents of the datetime_field
     *
     * @var string
     */
    public string $dateTimeField = "SUBSTRING(datetime_field, FROM 1 FOR 19)";

    /**
     * How to obtain the entire contents of the sqldate_test_field
     *
     * @var string
     */
    public string $sqlDateTestField = "SUBSTRING(datetime_field, FROM 1 FOR 10)";

    /**
     * How to obtain the entire contents of the offsetdate_test_field
     *
     * @var string
     */
    public string $offsetDateTestField = "SUBSTRING(offsetdate_test_field, FROM 1 FOR 19)";



    public function __construct()
    {
        $this->schemaOwner = $GLOBALS['schemaOwner'];
    }
}
