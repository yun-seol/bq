| ID | 테스트 항목 | API 엔드포인트 | 결과 | 비고 |
|:---:|:---|:---|:---:|:---|
| 1 | Admin (Events) - index.php | /admin/api/events/index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 2 | Admin (Menu) - delete.php | /admin/api/menu/delete.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/delete.php:13 |
| 3 | Admin (Menu) - get_max_sort_order.php | /admin/api/menu/get_max_sort_order.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/get_max_sort_order.php:14 |
| 4 | Admin (Menu) - list.php | /admin/api/menu/list.php | **SUCCESS** | Valid JSON |
| 5 | Admin (Menu) - list_one.php | /admin/api/menu/list_one.php | **SUCCESS** | App Error: 데이터베이스 오류가 발생했습니다: SQLSTATE[42S02]: Base table or view not found: 1146 Table 'plant.menus' doesn't exist |
| 6 | Admin (Menu) - top_levels.php | /admin/api/menu/top_levels.php | **SUCCESS** | Handled Response |
| 7 | Admin (Menu) - update.php | /admin/api/menu/update.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/update.php:13 |
| 8 | Admin (Menu) - write.php | /admin/api/menu/write.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/write.php:13 |
| 9 | Admin (Plants) - create.php | /admin/api/plants/create.php | **SUCCESS** | Handled Response |
| 10 | Admin (Plants) - delete.php | /admin/api/plants/delete.php | **SUCCESS** | Handled Response |
| 11 | Admin (Plants) - ensure_schema.php | /admin/api/plants/ensure_schema.php | **SUCCESS** | Handled Response |
| 12 | Admin (Plants) - get.php | /admin/api/plants/get.php | **SUCCESS** | Valid JSON |
| 13 | Admin (Plants) - import_csv.php | /admin/api/plants/import_csv.php | **SUCCESS** | Handled Response |
| 14 | Admin (Plants) - lastest.php | /admin/api/plants/lastest.php | **SUCCESS** | Handled Response |
| 15 | Admin (Plants) - list.php | /admin/api/plants/list.php | **SUCCESS** | Valid JSON |
| 16 | Admin (Plants) - temp_delete_photos.php | /admin/api/plants/temp_delete_photos.php | **SUCCESS** | Handled Response |
| 17 | Admin (Plants) - update.php | /admin/api/plants/update.php | **SUCCESS** | Handled Response |
| 18 | Admin (Popups) - index.php | /admin/api/popups/index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 19 | Admin (Reservation) - create.php | /admin/api/reservation/create.php | **SUCCESS** | Handled Response |
| 20 | Admin (Reservation) - ensure_schema.php | /admin/api/reservation/ensure_schema.php | **SUCCESS** | Handled Response |
| 21 | Admin (Reservation) - export_excel.php | /admin/api/reservation/export_excel.php | **SUCCESS** | HTML Output |
| 22 | Admin (Reservation) - export_pdf.php | /admin/api/reservation/export_pdf.php | **SUCCESS** | HTML Output |
| 23 | Admin (Reservation) - bulk_public_import.php | /admin/api/reservation/holidays/bulk_public_import.php | **SUCCESS** | Handled Response |
| 24 | Admin (Reservation) - get.php | /admin/api/reservation/holidays/get.php | **SUCCESS** | Valid JSON |
| 25 | Admin (Reservation) - save.php | /admin/api/reservation/holidays/save.php | **SUCCESS** | Handled Response |
| 26 | Admin (Reservation) - seed_from_file.php | /admin/api/reservation/holidays/seed_from_file.php | **SUCCESS** | Handled Response |
| 27 | Admin (Reservation) - seed_mondays.php | /admin/api/reservation/holidays/seed_mondays.php | **SUCCESS** | Handled Response |
| 28 | Admin (Reservation) - seed_mondays_2025_2035.php | /admin/api/reservation/holidays/seed_mondays_2025_2035.php | **SUCCESS** | Handled Response |
| 29 | Admin (Reservation) - status.php | /admin/api/reservation/holidays/status.php | **SUCCESS** | Valid JSON |
| 30 | Admin (Reservation) - toggle_date.php | /admin/api/reservation/holidays/toggle_date.php | **SUCCESS** | Handled Response |
| 31 | Admin (Reservation) - holidays_create.php | /admin/api/reservation/holidays_create.php | **SUCCESS** | Handled Response |
| 32 | Admin (Reservation) - holidays_delete.php | /admin/api/reservation/holidays_delete.php | **SUCCESS** | Handled Response |
| 33 | Admin (Reservation) - holidays_list.php | /admin/api/reservation/holidays_list.php | **SUCCESS** | Valid JSON |
| 34 | Admin (Reservation) - list.php | /admin/api/reservation/list.php | **SUCCESS** | Valid JSON |
| 35 | Admin (Reservation) - month_overview.php | /admin/api/reservation/month_overview.php | **SUCCESS** | Valid JSON |
| 36 | Admin (Reservation) - pricing_base_delete.php | /admin/api/reservation/pricing_base_delete.php | **SUCCESS** | Handled Response |
| 37 | Admin (Reservation) - pricing_base_get.php | /admin/api/reservation/pricing_base_get.php | **SUCCESS** | Valid JSON |
| 38 | Admin (Reservation) - pricing_base_save.php | /admin/api/reservation/pricing_base_save.php | **SUCCESS** | Handled Response |
| 39 | Admin (Reservation) - pricing_delete.php | /admin/api/reservation/pricing_delete.php | **SUCCESS** | Handled Response |
| 40 | Admin (Reservation) - pricing_get.php | /admin/api/reservation/pricing_get.php | **SUCCESS** | Valid JSON |
| 41 | Admin (Reservation) - pricing_item_delete.php | /admin/api/reservation/pricing_item_delete.php | **SUCCESS** | Handled Response |
| 42 | Admin (Reservation) - pricing_item_save.php | /admin/api/reservation/pricing_item_save.php | **SUCCESS** | Handled Response |
| 43 | Admin (Reservation) - pricing_items_get.php | /admin/api/reservation/pricing_items_get.php | **SUCCESS** | Valid JSON |
| 44 | Admin (Reservation) - pricing_set.php | /admin/api/reservation/pricing_set.php | **SUCCESS** | Handled Response |
| 45 | Admin (Reservation) - reservations_by_date.php | /admin/api/reservation/reservations_by_date.php | **SUCCESS** | Handled Response |
| 46 | Admin (Reservation) - timeslots_apply_range.php | /admin/api/reservation/timeslots_apply_range.php | **SUCCESS** | Handled Response |
| 47 | Admin (Reservation) - timeslots_get.php | /admin/api/reservation/timeslots_get.php | **SUCCESS** | Valid JSON |
| 48 | Admin (Reservation) - timeslots_reseed.php | /admin/api/reservation/timeslots_reseed.php | **SUCCESS** | Handled Response |
| 49 | Admin (Reservation) - timeslots_seed.php | /admin/api/reservation/timeslots_seed.php | **SUCCESS** | Handled Response |
| 50 | Admin (Reservation) - timeslots_set.php | /admin/api/reservation/timeslots_set.php | **SUCCESS** | Handled Response |
| 51 | Admin (Reservation) - update_status.php | /admin/api/reservation/update_status.php | **SUCCESS** | App Error: 잘못된 요청 |
| 52 | Admin (Reservation) - weekly_get.php | /admin/api/reservation/weekly_get.php | **SUCCESS** | Valid JSON |
| 53 | Admin (Reservation) - weekly_update.php | /admin/api/reservation/weekly_update.php | **SUCCESS** | Handled Response |
