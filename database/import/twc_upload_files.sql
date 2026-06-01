
LOAD DATA LOCAL INFILE '/home/user/Documents/walkingUploads/twc_products_delta.csv' INTO TABLE products  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6,@col7,@col8,@col9,@col10,@col11,@col12,@col13,@col14,@col15,@col16,@col17,@col18,@col19,@col20,@col21,@col22)
set
ip_sku = @col1,
ip_description = @col2,
product_short_name = @col3,
division_id = @col4,
department_id = @col5,
class_id = @col6,
vendor_id = @col7,
style_id = @col8,
color_id = @col9,
size_id = @col10,
sku = @col11,
gtin = @col12,
created_at = @col13,
last_modified_date = @col14,
wac_code = @col15,
export_flag = @col16,
footbed_id = @col17,
actual_costs = @col18,
last_valued_cost = @col19,
original_price = @col20,
current_price = @col21,
company_id = @col22;

LOAD DATA LOCAL INFILE '/home/user/Downloads/walkingUploads/twc_sizes.txt' INTO TABLE sizes  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6)
set company_id = @col1,
div_id = @col2,
vendor_id = @col3,
size_id = @col4,
size_friendly_name = @col5,
size_width = @col6;

LOAD DATA LOCAL INFILE '/home/user/Downloads/walkingUploads/twc_vendors.txt' INTO TABLE vendors  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2,@col3)
set
company_id = @col3,
vendor_id = @col1,
brand_name = @col2;

LOAD DATA LOCAL INFILE '/home/user/Downloads/walkingUploads/all_products.csv' INTO TABLE walkingco.inventory  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6,@col7,@col8,@col9,@col10,@col11,@col12,@col13,@col14,@col15,@col16,@col17,@col18,@col19,@col20,@col21,@col22,@col23,@col24,@col25,@col26)
set product_id = @col1,
product_description = @col2,
product_short_description = @col3,
division_id = @col4,
department_id = @col6,
subdepartment_id = @col8,
class_id = @col10,
vendor_id = @col12,
style = @col14,
color_id = @col15,
size_id = @col17,
long_item_number = @col19,
long_item_code_numeric = @col20,
gender = @col21,
footbed_code = @col22,
footbed = @col23,
create_datetime = @col24,
update_datetime = @col25,
web_action_codes_attr_idx = @col26;

UPDATE products p SET clsvenstyclr=CONCAT( LPAD(p.class_id,4,0), LPAD(p.vendor_id,5,0), LPAD(p.style_id,4,0), LPAD(p.color_id,3,0) );
UPDATE products p SET clsvensty=CONCAT( LPAD(p.class_id,4,0), LPAD(p.vendor_id,5,0), LPAD(p.style_id,4,0) );

LOAD DATA LOCAL INFILE '/home/ihnat/Downloads/twc_upload_files/inventory.txt' INTO TABLE inventory_quantities  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\r\n' IGNORE 1 LINES (@col1,@col2,@col3,@col4,@col5,@col6)
set company_id = @col1,
sku = @col2,
qty = @col3;

LOAD DATA LOCAL INFILE '/home/ihnat/Downloads/twc_upload_files/Current_ShipHero_Inventory.csv' INTO TABLE shiphero_items  FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' LINES TERMINATED BY '\n' IGNORE 1 LINES (@col1,@col2)
set
sku = @col2;