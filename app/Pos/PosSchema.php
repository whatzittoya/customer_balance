<?php

namespace App\Pos;

use Illuminate\Database\ConnectionInterface;

/**
 * The three tables Point Member needs in a store's POS database, with the
 * columns and types of a Quinos POS database (its foreign keys to tables this
 * app doesn't use are left out). Used to set up a new, blank store database.
 */
class PosSchema
{
    public const TABLES = ['tbl_customers', 'tbl_employees', 'tbl_point_transactions'];

    public static function create(ConnectionInterface $pos): void
    {
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_customers` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `active` bit(1) NOT NULL, `address` varchar(255) DEFAULT NULL,
            `birthday` date DEFAULT NULL, `cardNo` varchar(255) DEFAULT NULL, `code` varchar(255) DEFAULT NULL,
            `country` varchar(255) DEFAULT NULL, `created` date DEFAULT NULL, `email` varchar(255) DEFAULT NULL,
            `expired` date DEFAULT NULL, `fax` varchar(255) DEFAULT NULL, `gender` varchar(255) DEFAULT NULL,
            `image` longblob DEFAULT NULL, `name` varchar(255) DEFAULT NULL, `notes` longtext DEFAULT NULL,
            `phone1` varchar(255) DEFAULT NULL, `phone2` varchar(255) DEFAULT NULL, `postcode` varchar(255) DEFAULT NULL,
            `state` varchar(255) DEFAULT NULL, `suburb` varchar(255) DEFAULT NULL, `type` varchar(255) DEFAULT NULL,
            `member_id` bigint(20) DEFAULT NULL, `arDue` float DEFAULT NULL, `arLimit` float DEFAULT NULL,
            `balance` double DEFAULT NULL, `calculated` bit(1) DEFAULT NULL, `refunded` bit(1) DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `member_id` (`member_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_employees` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `active` bit(1) NOT NULL, `address` varchar(255) DEFAULT NULL,
            `attendanceCard` varchar(255) DEFAULT NULL, `birthday` date DEFAULT NULL, `code` varchar(255) DEFAULT NULL,
            `country` varchar(255) DEFAULT NULL, `driver` bit(1) NOT NULL, `email` varchar(255) DEFAULT NULL,
            `fax` varchar(255) DEFAULT NULL, `gender` varchar(255) DEFAULT NULL, `image` longblob DEFAULT NULL,
            `jobTitle` varchar(255) DEFAULT NULL, `joined` date DEFAULT NULL, `loginCard` varchar(255) DEFAULT NULL,
            `name` varchar(255) DEFAULT NULL, `notes` longtext DEFAULT NULL, `phone1` varchar(255) DEFAULT NULL,
            `phone2` varchar(255) DEFAULT NULL, `pin` varchar(255) DEFAULT NULL, `postcode` varchar(255) DEFAULT NULL,
            `resigned` bit(1) NOT NULL, `shortName` varchar(255) DEFAULT NULL, `state` varchar(255) DEFAULT NULL,
            `suburb` varchar(255) DEFAULT NULL, `security_id` bigint(20) DEFAULT NULL,
            PRIMARY KEY (`id`), KEY `pin` (`pin`,`loginCard`,`attendanceCard`), KEY `security_id` (`security_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
        $pos->statement("CREATE TABLE IF NOT EXISTS `tbl_point_transactions` (
            `id` bigint(20) NOT NULL AUTO_INCREMENT, `amount` float NOT NULL, `code` varchar(255) DEFAULT NULL,
            `customerName` varchar(255) DEFAULT NULL, `date` datetime DEFAULT NULL, `member` varchar(255) DEFAULT NULL,
            `remark` varchar(255) DEFAULT NULL, `customerCode` varchar(255) DEFAULT NULL,
            `employeeName` varchar(255) DEFAULT NULL, `invoiceId` bigint(20) DEFAULT NULL,
            `memberName` varchar(255) DEFAULT NULL, `outlet` varchar(255) DEFAULT NULL,
            `paymentMethod` varchar(255) DEFAULT NULL, `paymentRemark` varchar(255) DEFAULT NULL,
            `station` varchar(255) DEFAULT NULL, PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1");
    }
}
