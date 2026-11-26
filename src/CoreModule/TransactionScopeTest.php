<?php

/**
 * Tests cases for transaction scope handling functions of ADOdb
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

namespace MNewnham\ADOdbUnitTest\CoreModule;

use MNewnham\ADOdbUnitTest\ADOdbTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Class TransactionScopeTest
 *
 * Test cases for for ADOdb Tranaction Scope functionality
 */
class TransactionScopeTest extends ADOdbTestCase
{
    protected ?object $db;
    protected ?string $adoDriver;
    protected ?object $dataDictionary;

    protected bool $skipFollowingTests = false;

    /**
     * Set up the test environment first time
     *
     * @return void
     */
    public static function setupBeforeClass(): void
    {

        $db        = $GLOBALS['ADOdbConnection'];
        $adoDriver = $GLOBALS['ADOdriver'];

        /*
        * Fixes previously damaged transactions if necessary
        */
        $db->startTrans();
        $SQL = "UPDATE testtable_3 SET varchar_field='LINE 1' WHERE varchar_field IS NULL";
        $db->execute($SQL);
        $db->completeTrans();

        if ($GLOBALS['DriverControl']->supportsDropIfExists) {
            $sql = "DROP TABLE IF EXISTS transaction_fail_table";

            if ($GLOBALS['DriverControl']->dictionaryRequireTransactions) {
                $db->startTrans();
            }

            $db->execute($sql);

            if ($GLOBALS['DriverControl']->dictionaryRequireTransactions) {
                $db->completeTrans();
            }
        }


        $flds = "
        id I UNIQUE PRIMARY KEY,
        char_field C(20)
        ";

        $sqlArray = $GLOBALS['ADOdataDictionary']->createTableSQL(
            'transaction_fail_table',
            $flds
        );


        if ($GLOBALS['DriverControl']->dictionaryRequireTransactions) {
            $db->completeTrans();
        }
        
        $response = $GLOBALS['ADOdataDictionary']->executeSqlArray($sqlArray);
        
        if ($GLOBALS['DriverControl']->dictionaryRequireTransactions) {
            $db->completeTrans();
        }

    }


    /**
     * Set up the test environment
     *
     * @return void
     */
    public function setup(): void
    {

        parent::setup();

        if (!$this->db->hasTransactions) {
            $this->skipFollowingTests = true;
            $this->markTestSkipped(
                'This database driver does not support transactions'
            );
        }
    }

    /**
     * Tests the smart transaction handling capabilities
     *
     * @return void
     */
    public function testStartCompleteTransaction(): void
    {

        if ($this->skipFollowingTests) {
            $this->markTestSkipped(
                'Skipping testStartCompleteTransaction as it ' .
                'is not applicable for the current driver'
            );
        }

        foreach ($this->testFetchModes as $fetchMode => $fetchDescription) {
            $this->insertFetchMode($fetchMode);

            if ($fetchMode == 0 || $fetchMode == 3) {
                $idField = 0;
                $vcField = 1;
            } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
                $idField = 'ID';
                $vcField = 'VARCHAR_FIELD';
            } else {
                $idField = 'id';
                $vcField = 'varchar_field';
            }

            $this->db->StartTrans();

            $this->assertEquals(
                1,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction did not start correctly, ' .
                    'transCnt should be equal to 1',
                    $fetchDescription
                )
            );

            $sql = "SELECT id, varchar_field
                      FROM testtable_3 
                  ORDER BY id";

            $result = $this->db->selectLimit($sql, 1);
            $baseData = $result->fetchRow();

            $this->assertSame(
                $baseData[$vcField],
                'LINE 1',
                sprintf(
                    '[%s] Test should start with field initialized to "LINE 1"',
                    $fetchDescription
                )
            );

            $sql = "UPDATE testtable_3 
                    SET varchar_field = 'transaction test' 
                    WHERE id = 1";

            list($result, $errno, $errmsg) = $this->executeSqlString($sql, null, false);

            if ($errno > 0) {
                $this->failTest(
                    sprintf(
                        '[%s] Cannot set varchar_field error [%s] %s',
                        $fetchDescription,
                        $errno,
                        $errmsg
                    )
                );
                return;
            }

            /*
            * Check that the data has been updated in the transaction
            */
            $sql = "SELECT varchar_field
                    FROM testtable_3 
                    WHERE id = {$baseData[$idField]}";

            $preCommit = $this->db->getOne($sql);

            $this->assertEquals(
                'transaction test',
                $preCommit,
                sprintf(
                    '[%s] Data should be updated in the transaction',
                    $fetchDescription
                )
            );

            /*
            * Now we will rollback the transaction
            */
            $this->assertEquals(
                1,
                $this->db->transOff,
                sprintf(
                    '[%s] Smart Transactions should not ' .
                    'be interspersed woth standard transactions',
                    $fetchDescription
                )
            );


            /*
            * Test the transaction to rollback at completion
            */
            $this->db->failTrans();

            list($errno, $errmsg) = $this->assertADOdbError('failTrans()');

            if ($errno > 0) {
                return;
            }

            $this->assertEquals(
                1,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction count still should be 1 after rolling back the ' .
                    'transaction but before the completeTrans()',
                    $fetchDescription
                )
            );

            $sql = "SELECT varchar_field 
                    FROM testtable_3 
                    WHERE id = {$baseData[$idField]}";

            $postRollback = $this->db->getOne($sql);

            list($errno, $errmsg) = $this->assertADOdbError($sql);

            if ($errno > 0) {
                return;
            }

            $this->assertEquals(
                'transaction test',
                $postRollback,
                sprintf(
                    '[%s] Data should still be the updated value ' .
                    'after rolling back the transaction',
                    $fetchDescription
                )
            );

            $transactionFailed = $this->db->hasFailedTrans();

            $this->assertTrue(
                $transactionFailed,
                'hasFailedTrans() should report true'
            );


            $this->db->CompleteTrans();
            list($errno, $errmsg) = $this->assertADOdbError('completeTrans()');

            if ($errno > 0) {
                return;
            }

            $this->assertEquals(
                0,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction count $transCnt should now equal 0 ' .
                    'after completing the transaction',
                    $fetchDescription
                )
            );

            if ($this->db->transCnt > 0) {
                $this->fail(
                    sprintf(
                        '[%s] Trans Count shoud be 0 but is %d',
                        $fetchDescription,
                        $this->db->transCnt
                    )
                );
                return;
            }

            $sql = "SELECT varchar_field 
                    FROM testtable_3 
                    WHERE id = {$baseData[$idField]}";

            $postCommit = $this->db->getOne($sql);
            list($errno, $errmsg) = $this->assertADOdbError($sql);

            if ($errno > 0) {
                return;
            }

            $this->assertEquals(
                $baseData[$vcField],
                $postCommit,
                sprintf(
                    '[%s] Data should now be reverted to the original ' .
                    'value after committing the transaction',
                    $fetchDescription
                )
            );
        }
    }

    /**
     * Test beginning a transaction, committing it, and checking the data
     *
     * @return void
     */
    public function testBeginCommitTransaction(): void
    {
        if ($this->skipFollowingTests) {
            $this->markTestSkipped(
                'Skipping testBeginCommitTransaction as it ' .
                'is not applicable for the current driver'
            );
        }

        foreach ($this->testFetchModes as $fetchMode => $fetchDescription) {
            $this->insertFetchMode($fetchMode);

            if ($fetchMode == 0 || $fetchMode == 3) {
                $idField = 0;
                $vcField = 1;
            } elseif (ADODB_ASSOC_CASE == ADODB_ASSOC_CASE_UPPER) {
                $idField = 'ID';
                $vcField = 'VARCHAR_FIELD';
            } else {
                $idField = 'id';
                $vcField = 'varchar_field';
            }

            $this->db->beginTrans();

            $this->assertEquals(
                1,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction did not start correctly,' .
                    'transCnt should be equal to 1',
                    $fetchDescription
                )
            );

            $sql = "SELECT id, varchar_field 
                    FROM testtable_3 
                ORDER BY id";

            $result = $this->db->selectLimit($sql, 1);
            $baseData = $result->fetchRow();

            list($errno, $errmsg) = $this->assertADOdbError($sql);

            if ($errno > 0) {
                return;
            }

            $sql = "UPDATE testtable_3 
                    SET varchar_field = 'transaction test' 
                    WHERE id = 1";

            $this->db->execute($sql);
            list($result, $errno, $errmsg) = $this->executeSqlString($sql, null, false);

            if ($errno > 0) {
                return;
            }

            /*
            * Check that the data has been updated in the transaction
            */
            $sql = "SELECT varchar_field 
                    FROM testtable_3 
                    WHERE id = {$baseData[$idField]}";
            $preCommit = $this->db->getOne($sql);

            list($errno, $errmsg) = $this->assertADOdbError($sql);

            if ($errno > 0) {
                return;
            }

            $this->assertEquals(
                'transaction test',
                $preCommit,
                sprintf(
                    '[%s] VARCHAR_FIELD Data should have been updated ' .
                     'in the transaction before commit',
                    $fetchDescription
                )
            );

            $this->db->rollbackTrans();

            $this->db->CommitTrans();


            list($errno, $errmsg) = $this->assertADOdbError('commitTrans()');
            /*
            * Check that the data has been rolled back in the transaction
            */
            $sql = "SELECT varchar_field 
                    FROM testtable_3 
                    WHERE id = {$baseData[$idField]}";

            $postCommit = $this->db->getOne($sql);

            list($errno, $errmsg) = $this->assertADOdbError($sql);

            if ($errno > 0) {
                return;
            }
            $this->assertEquals(
                $baseData[$vcField],
                $postCommit,
                sprintf(
                    '[%s] VARCHAR_FIELD Data should now be rolled back ' .
                     'in the transaction after commit',
                    $fetchDescription
                )
            );
        }
    }

    /**
     * Test beginning a transaction, committing it, and checking the data
     *
     * @return void
     */
    public function testBeginAndCommitWithFailTransaction(): void
    {
        if ($this->skipFollowingTests) {
            $this->markTestSkipped(
                'Skipping testBeginAndFailTransaction as it ' .
                'is not applicable for the current driver'
            );
        }

        foreach ($this->testFetchModes as $fetchMode => $fetchDescription) {
            $this->insertFetchMode($fetchMode);

            $this->db->beginTrans();
            $sql = "DELETE FROM transaction_fail_table";
            $this->db->execute($sql);

            $this->db->commitTrans();

            $this->db->beginTrans();

            $this->assertEquals(
                1,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction did not start correctly,' .
                    'transCnt should be equal to 1',
                    $fetchDescription
                )
            );

            /*
            * First insertion sets up a record that will be duplicated causing
            a constraint failure
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (1, 'FIRST')"; 
           
            $this->db->execute($sql);
           
            /*
            * Second insertion will generate an error which should
            * cause the transaction scope to fail
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (1, 'SECOND')"; 
           
            $this->db->execute($sql);

            /*
            * third insertion will complete without error which should
            * confuse the error handling
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (2, 'THIRD')"; 
           
            $this->db->execute($sql);

            $success = $this->db->CommitTrans();

            $this->assertFalse(
                $success,
                sprintf(
                    '[%s] CommitTrans should have failed commit ' .
                     'because a primary key constraint has failed',
                    $fetchDescription
                )
            );

            $sql = "SELECT COUNT(*) FROM transaction_fail_table";
            $count = $this->db->getOne($sql);

            $this->assertEquals(
                0,
                $count,
                'The count of transactions should be zero. ' . 
                'All transactions inside the scope should have been rolled back'
            );
        }
    }

    /**
     * Test beginning a transaction, committing it, and checking the data
     *
     * @return void
     */
    public function testStartAndCompleteWithFailTransaction(): void
    {
        if ($this->skipFollowingTests) {
            $this->markTestSkipped(
                'Skipping testBeginAndFailTransaction as it ' .
                'is not applicable for the current driver'
            );
        }

        foreach ($this->testFetchModes as $fetchMode => $fetchDescription) {
            $this->insertFetchMode($fetchMode);

            $this->db->startTrans();
            $sql = "DELETE FROM transaction_fail_table";
            $this->db->execute($sql);

            $this->db->completeTrans();

            $this->db->startTrans();

            $this->assertEquals(
                1,
                $this->db->transCnt,
                sprintf(
                    '[%s] Transaction did not start correctly,' .
                    'transCnt should be equal to 1',
                    $fetchDescription
                )
            );

            /*
            * First insertion sets up a record that will be duplicated causing
            a constraint failure
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (1, 'FIRST')"; 
           
            $result = $this->db->execute($sql);
           
            /*
            * Second insertion will generate an error which should
            * cause the transaction scope to fail
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (1, 'SECOND')"; 
           
            $result = $this->db->execute($sql);

            /*
            * third insertion will complete without error which should
            * confuse the error handling
            */
            $sql = "INSERT INTO transaction_fail_table(id, char_field) VALUES (2, 'THIRD')"; 
           
            $result = $this->db->execute($sql);
          
            $success = $this->db->CompleteTrans();

            $this->assertFalse(
                $success,
                sprintf(
                    '[%s] CompleteTrans should have failed commit ' .
                     'because a primary key constraint has failed',
                    $fetchDescription
                )
            );
        }
    }
}
