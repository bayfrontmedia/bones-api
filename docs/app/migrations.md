# Migrations

The app migrations are located at `/app/Migrations`.

Bones migrations documentation can be found [here](https://github.com/bayfrontmedia/bones/blob/master/docs/services/db.md#migrations).

- [CreateBucketsTable](#createbucketstable)
- [CreateLogsTable](#createlogstable)

## CreateBucketsTable

The `CreateBucketsTable` migration handles the table necessary for the [Leaky Bucket PDO adapter](bootstrap.md).
The table name is defined in the [app config file](configuration.md#app).

## CreateLogsTable

The `CreateLogsTable` migration handles the table necessary for the [Monolog PDO handler](bootstrap.md).
The table name is defined in the [app config file](configuration.md#app).