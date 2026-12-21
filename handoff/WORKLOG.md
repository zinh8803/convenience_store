# Review PR #1

Bổ sung 4 test hồi quy cookie, mobile, quyền chi nhánh và trả hàng. Cả 4 đạt (34 assertions) với SQLite in-memory qua php -d extension=pdo_sqlite vendor/bin/phpunit --filter ReviewTest trong api/.

API đạt 11 test, 585 assertions trên SQLite.

# Review PR #2

Web đạt lint, typecheck, 3 test Node và build với Node 22.22.3.
