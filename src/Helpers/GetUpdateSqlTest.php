<?php

/**
 * Tests for the getUpdateSql method
 *
 * This file is part of ADOdb-unittest, a PHPUnit test suite for
 * the ADOdb Database Abstraction Layer library for PHP.
 *
 * PHP version 8.0.0+
 *
 * @category  Library
 * @package   ADOdb-unittest
 * @author    Mark Newnham <mnewnham@github.com>
 * @copyright 2025,2026 Mark Newnham
 * @license   MIT https://en.wikipedia.org/wiki/MIT_License
 *
 * @link https://github.com/mnewnham/adodb-unittest This projects home site
 * @link https://adodb.org ADOdbProject's web site and documentation
 * @link https://github.com/ADOdb/ADOdb Source code and issue tracker
 */

namespace MNewnham\ADOdbUnitTest\Helpers;

use MNewnham\ADOdbUnitTest\Helpers\HelperFunctions;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Class getUpdateSqlTest
 * Test cases for getUpdateSql
 */
class GetUpdateSqlTest extends HelperFunctions
{
    /**
     * Set up the test environment first time
     *
     * @return void
     */
    public static function setupBeforeClass(): void
    {
        $db        = $GLOBALS['ADOdbConnection'];

        parent::setupBeforeClass();

        /*
        * Now inject a record into the file so that it can be updated
        */
        $sql = "SELECT * FROM autoexecute WHERE id=-1";

        $template = $db->execute($sql);

        $ar = array(
            // 'id' => 1,
            'varchar_field' => "GETINSERTSQL'0", //$this->db->qStr("GETINSERTSQL'0") . $fetchMode,
            'integer_field' => 99,
            'number_run_field' => 30010,
            'date_field' => date('Y-m-d')
        );

        /*
        * This should create a record populated with default values and the
        * next available id
        */
        $sql = $db->getInsertSql($template, $ar);

        $db->startTrans();
        $response = $db->execute($sql);
        $db->completeTrans();

    }

    /**
     * Test for {@see ADODConnection::getUpdateSql()}
     *
     * @link https://adodb.org/dokuwiki/doku.php?id=v5:dictionary:getupdatesql
     *
     * @return void
     */
     #[DataProvider('globalProviderFetchModes')]
    public function testGetUpdateSqlWithUnboundAndValidArray(
        int $fetchMode,
        string $fetchDescription
    ): void {

         $this->insertFetchMode($fetchMode);

         $sql = "SELECT {$this->db->ifNull('MAX(id)', 0)} FROM autoexecute";
         $lastId = $this->db->getOne($sql);

         $sql = "SELECT * FROM autoexecute WHERE id=$lastId";

         list ($template,$errno,$errmsg) = $this->executeSqlString($sql);

         $ar = array(
            'varchar_field' => 'GETUPDATESQL0' . $fetchMode,
            'integer_field' => 99,
            'number_run_field' => 4001 + $fetchMode,
            'decimal_eval_field+' => 2.5,
            'varchar_eval_field!' => "CASE WHEN number_run_field < 4003 THEN 'HELLO' ELSE 'GOODBYE' END"
         );

        /*
        * This should create a record populated with default values and the
        * next available id
        */
        $sql = $this->db->getUpdateSql($template, $ar);

        $this->db->startTrans();
        $response = $this->db->execute($sql);
        $this->db->completeTrans();

        if (is_object($response)) {
             $reflection = new \ReflectionClass($response);
             $shortName  = $reflection->getShortName();
             $ok = (strtolower(substr($shortName, -5)) == 'empty');

             $this->assertTrue(
                 $ok,
                 'getUpdateSql should return an empty ADORecordSet object ' .
                 'If the record is updated successfully, returned ' . $shortName
             );
         }

        $table   = _adodb_quote_fieldname($this->db, 'autoexecute');
        $idField = _adodb_quote_fieldname($this->db, 'id');

        $sql = "SELECT varchar_field,integer_field, decimal_eval_field, varchar_eval_field 
                FROM $table ORDER BY $idField DESC";
        $result = $this->db->selectLimit($sql, 1);
        $newRecord = $result->fetchRow();

        $this->assertIsArray(
            $newRecord,
            'autoexecute lookup failed'
        );

        $this->assertNotEmpty(
            $newRecord,
            'Empty autoexecute recordset'
        );

        if ($fetchMode == 0 || $fetchMode == 3) {
            $field = 0;
        } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
            $field = 'VARCHAR_FIELD';
        } else {
            $field = 'varchar_field';
        }

        $value = $newRecord[$field];

        $this->assertSame(
            'GETUPDATESQL0' . $fetchMode,
            $value,
            sprintf(
                '[%s] updated record should have an varchar_field value %s',
                $fetchDescription,
                'GETUPDATESQL0' . $fetchMode
            )
        );
    }

    /**
     * Test for {@see ADODConnection::getUpdateSql()}
     *
     * @link https://adodb.org/dokuwiki/doku.php?id=v5:dictionary:getupdatesql
     *
     * @return void
     */
     #[DataProvider('globalProviderFetchModes')]
    public function testGetUpdateSqlWithUnboundAndInvalidArray(
        int $fetchMode,
        string $fetchDescription
    ): void {

        $this->insertFetchMode($fetchMode);

        for ($forceMode = 0; $forceMode < 2; $forceMode++) {
            $sql = "SELECT {$this->db->ifNull('MAX(id)', 0)} FROM autoexecute";
            $lastId = $this->db->getOne($sql);

            $sql = "SELECT * FROM autoexecute WHERE id=$lastId";

            list ($template,$errno,$errmsg) = $this->executeSqlString($sql);

            $ar = array(
                'varchar_field' => 'GETUPDATESQL0' . $fetchMode . $forceMode,
                'integer_field' => 99,
                'number_run_field' => 4001 + $fetchMode + (10 * $forceMode),
                'some_invalid_field' => 'ABC123'
            );

            /*
            * This should create a record populated with default values and the
            * next available id
            */

            $sql = $this->db->getUpdateSql($template, $ar, $forceMode);

            $this->db->startTrans();
            $response = $this->db->execute($sql);
            $this->db->completeTrans();

            $this->assertIsObject(
                $response,
                'updates should return an object ' .
                'If the record is updated successfully'
            );

            if (is_object($response)) {
                $reflection = new \ReflectionClass($response);
                $shortName  = $reflection->getShortName();
                $ok = (strtolower(substr($shortName, -5)) == 'empty');

                $this->assertTrue(
                    $ok,
                    'getUpdateSql should return an empty ADORecordSet object ' .
                    'If the record is updated successfully, returned ' . $shortName
                );
            }
           
            $sql = "SELECT varchar_field,integer_field FROM autoexecute ORDER BY id DESC";
            $result = $this->db->selectLimit($sql, 1);
            $newRecord = $result->fetchRow();

            $this->assertIsArray(
                $newRecord,
                'autoexecute lookup failed'
            );

            $this->assertNotEmpty(
                $newRecord,
                'Empty autoexecute recordset'
            );

            if ($fetchMode == 0 || $fetchMode == 3) {
                $field = 0;
            } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
                $field = 'VARCHAR_FIELD';
            } else {
                $field = 'varchar_field';
            }

            $value = $newRecord[$field];

            $this->assertSame(
                'GETUPDATESQL0' . $fetchMode . $forceMode,
                $value,
                sprintf(
                    '[%s] [FORCE=%s] updated record should have an varchar_field value %s',
                    $fetchDescription,
                    $forceMode,
                    'GETUPDATESQL0' . $fetchMode  . $forceMode
                )
            );
        }
    }

    /**
     * Test for {@see ADODConnection::getUpdateSql()}
     *
     * @link https://adodb.org/dokuwiki/doku.php?id=v5:dictionary:getupdatesql
     *
     * @return void
     */
     #[DataProvider('globalProviderFetchModes')]
    public function testGetUpdateSqlWithBoundAndValidArray(
        int $fetchMode,
        string $fetchDescription
    ): void {

         $this->insertFetchMode($fetchMode);

         $sql = "SELECT {$this->db->ifNull('MAX(id)', 0)} FROM autoexecute";
         $lastId = $this->db->getOne($sql);

         $this->db->param(false);
         $p1 = $this->db->param('p1');
         $bind = [
            'p1' => $lastId
         ];

        $sql = "SELECT * FROM autoexecute WHERE id=$p1";

        list ($template,$errno,$errmsg) = $this->executeSqlString($sql, $bind, false);

        $templateFields = array_values($template->fields);
        
        $this->assertArrayHasKey(
            0,
            $templateFields,
            'No autoexecute record available to create template'
        );

        $ar = array(
            'varchar_field' => 'GETUPDATESQL0' . $fetchMode,
            'integer_field' => 99,
            'number_run_field' => 4001 + $fetchMode
        );

        /*
        * This should create a record populated with default values and the
        * next available id
        */

        $sql = $this->db->getUpdateSql($template, $ar);

        $this->db->startTrans();
        $response = $this->db->execute($sql, $bind);
        $this->db->completeTrans();

        if (is_object($response)) {
            $reflection = new \ReflectionClass($response);
            $shortName  = $reflection->getShortName();
            $ok = (strtolower(substr($shortName, -5)) == 'empty');

            $this->assertTrue(
                $ok,
                'getUpdateSql should return an empty ADORecordSet object ' .
                'If the record is updated successfully, returned ' . $shortName
            );
        }

        $sql = "SELECT varchar_field,integer_field FROM autoexecute ORDER BY id DESC";
        $result = $this->db->selectLimit($sql, 1);
        $newRecord = $result->fetchRow();

        $this->assertIsArray(
            $newRecord,
            'autoexecute lookup failed'
        );

        $this->assertNotEmpty(
            $newRecord,
            'Empty autoexecute recordset'
        );

        if ($fetchMode == 0 || $fetchMode == 3) {
            $field = 0;
        } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
            $field = 'VARCHAR_FIELD';
        } else {
            $field = 'varchar_field';
        }

        $value = $newRecord[$field];

        $this->assertSame(
            'GETUPDATESQL0' . $fetchMode,
            $value,
            sprintf(
                '[%s] updated record should have an varchar_field value %s',
                $fetchDescription,
                'GETUPDATESQL0' . $fetchMode
            )
        );
    }

    /**
     * Test for {@see ADODConnection::getUpdateSql()}
     *
     * @link https://adodb.org/dokuwiki/doku.php?id=v5:dictionary:getupdatesql
     *
     * @return void
     */
     #[DataProvider('globalProviderFetchModes')]
    public function testGetUpdateSqlWithBoundAndInvalidArray(
        int $fetchMode,
        string $fetchDescription
    ): void {

         $this->insertFetchMode($fetchMode);
         for ($forceMode = 0; $forceMode < 2; $forceMode++) {
            $sql = "SELECT {$this->db->ifNull('MAX(id)', 0)} FROM autoexecute";
            $lastId = $this->db->getOne($sql);

            $this->db->param(false);
            $p1 = $this->db->param('p1');
            $bind = [
                'p1' => $lastId
            ];

            $sql = "SELECT * FROM autoexecute WHERE id=$p1";

            list ($template,$errno,$errmsg) = $this->executeSqlString($sql, $bind);

            $ar = array(
                'varchar_field' => 'GETUPDATESQL0' . $fetchMode . $forceMode,
                'integer_field' => 99,
                'number_run_field' => 4001 + $fetchMode + (10 * $forceMode),
                'some_invalid_field' => 'ABC123'
            );

            /*
            * This should update the existing record
            */

            $sql = $this->db->getUpdateSql($template, $ar, $forceMode);

            $this->db->startTrans();
            $response = $this->db->execute($sql, $bind);         
            $this->db->completeTrans();


            $this->assertIsObject(
                $response,
                'updates should return an object ' .
                'If the record is updated successfully'
            );

            if (is_object($response)) {
                $reflection = new \ReflectionClass($response);
                $shortName  = $reflection->getShortName();
                $ok = (strtolower(substr($shortName, -5)) == 'empty');

                $this->assertTrue(
                    $ok,
                    'getUpdateSql should return an empty ADORecordSet object ' .
                    'If the record is created successfully, returned ' . $shortName
                );
            }

            $sql = "SELECT varchar_field,integer_field FROM autoexecute ORDER BY id DESC";
            $result = $this->db->selectLimit($sql, 1);
            $newRecord = $result->fetchRow();

            $this->assertIsArray(
                $newRecord,
                'autoexecute lookup failed'
            );

            $this->assertNotEmpty(
                $newRecord,
                'Empty autoexecute recordset'
            );

            if ($fetchMode == 0 || $fetchMode == 3) {
                $field = 0;
            } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
                $field = 'VARCHAR_FIELD';
            } else {
                $field = 'varchar_field';
            }

            $value = $newRecord[$field];

            $this->assertSame(
                'GETUPDATESQL0' . $fetchMode . $forceMode,
                $value,
                sprintf(
                    '[%s] [FORCE=%s] updated record should have an varchar_field value %s',
                    $fetchDescription,
                    $forceMode,
                    'GETUPDATESQL0' . $fetchMode  . $forceMode
                )
            );
         }
    }

    /**
     * Test for {@see ADODConnection::getUpdateSql()}
     *
     * @link https://adodb.org/dokuwiki/doku.php?id=v5:dictionary:getupdatesql
     *
     * @return void
     */
     #[DataProvider('globalProviderFetchModes')]
    public function testGetUpdateSqlWithBoundAndRecordSubset(
        int $fetchMode,
        string $fetchDescription
    ): void {

        $this->markTestSkipped('Cannot resolve complex query');
        return;
        $this->insertFetchMode($fetchMode);
        for ($forceMode = 0; $forceMode < 2; $forceMode++) {
            $sql = "SELECT {$this->db->ifNull('MAX(id)', 0)} FROM autoexecute";
            $lastId = $this->db->getOne($sql);

            $this->db->param(false);
            $p1 = $this->db->param('p1');
            $bind = [
                'p1' => $lastId
            ];

            $sql = "SELECT varchar_field, integer_field 
                      FROM autoexecute 
                     WHERE id=$p1 AND integer_field >=0 
                       AND varchar_field LIKE 'G%' 
                       AND NOT EXISTS(SELECT ax.id FROM autoexecute ax WHERE ax.id<0 AND ax.integer_field < 0)
                  ORDER BY integer_field";

            list ($template,$errno,$errmsg) = $this->executeSqlString($sql, $bind);

            $ar = array(
                'varchar_field' => 'GETUPDATESQL0' . $fetchMode . $forceMode . '-1',
                'integer_field+' => 1,
                //'number_run_field' => 4001 + $fetchMode + (10 * $forceMode),
                //'some_invalid_field' => 'ABC123'
            );

            /*
            * This should  update the record fields that are retrieved
            */

            $sql = $this->db->getUpdateSql($template, $ar, $forceMode);

            $response = $this->db->execute($sql, $bind);

            $this->assertIsObject(
                $response,
                'updates should return an object ' .
                'If the record is updated successfully'
            );

            if (is_object($response)) {
                $reflection = new \ReflectionClass($response);
                $shortName  = $reflection->getShortName();
                $ok = (strtolower(substr($shortName, -5)) == 'empty');

                $this->assertTrue(
                    $ok,
                    'getUpdateSql should return an empty ADORecordSet object ' .
                    'If the record is created successfully, returned ' . $shortName
                );
            }

            $sql = "SELECT varchar_field,integer_field FROM autoexecute ORDER BY id DESC";
            $result = $this->db->selectLimit($sql, 1);
            $newRecord = $result->fetchRow();

            $this->assertIsArray(
                $newRecord,
                'autoexecute lookup failed'
            );

            $this->assertNotEmpty(
                $newRecord,
                'Empty autoexecute recordset'
            );

            if ($fetchMode == 0 || $fetchMode == 3) {
                $field = 0;
            } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
                $field = 'VARCHAR_FIELD';
            } else {
                $field = 'varchar_field';
            }

            $value = $newRecord[$field];

            $this->assertSame(
                'GETUPDATESQL0' . $fetchMode . $forceMode . '-1',
                $value,
                sprintf(
                    '[%s] [FORCE=%s] updated record should have an varchar_field value %s',
                    $fetchDescription,
                    $forceMode,
                    'GETUPDATESQL0' . $fetchMode  . $forceMode . '-1'
                )
            );
        }
    }
}
