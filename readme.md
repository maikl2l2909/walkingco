## TWC Inventory service (twctools)

### Setup

1. create new empty database and import data from the dump file ```mysql -u username -p walkingco < dump.sql```
2. ```git clone https://bitbucket.org/elasticsoft/walkingco .```
3. ```git checkout -b ticket_name```
4. ```cp .env.example .env```
5. edit .env file according to local environment. Change INVENTORY_UPLOAD_PATH to the folder where the export files are located
6. ```php artisan migrate```

#### How to use
- Web: ```php artisan serve```
- Console: ```php artisan your-command:name```