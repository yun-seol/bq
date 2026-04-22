| ID | 테스트 항목 | API 엔드포인트 | 결과 | 비고 |
|:---:|:---|:---|:---:|:---|
| 1 | Admin (Banners) - index.php | /admin/api/banners/index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 2 | Admin (Board) - create.php | /admin/api/board/create.php | **SUCCESS** | Handled Response |
| 3 | Admin (Board) - crop_thumbnail.php | /admin/api/board/crop_thumbnail.php | **SUCCESS** | Handled Response |
| 4 | Admin (Board) - delete.php | /admin/api/board/delete.php | **SUCCESS** | Handled Response |
| 5 | Admin (Board) - list.php | /admin/api/board/list.php | **SUCCESS** | Valid JSON |
| 6 | Admin (Board) - register_youtube.php | /admin/api/board/register_youtube.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/board/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/board/register_youtube.php:6 |
| 7 | Admin (Board) - rss.php | /admin/api/board/rss.php | **FAIL** | Invalid Output |
| 8 | Admin (Board) - save_attachments.php | /admin/api/board/save_attachments.php | **SUCCESS** | Handled Response |
| 9 | Admin (Board) - update.php | /admin/api/board/update.php | **SUCCESS** | Handled Response |
| 10 | Admin (Board) - upload.php | /admin/api/board/upload.php | **SUCCESS** | Handled Response |
| 11 | Admin (Board) - view.php | /admin/api/board/view.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/board/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/board/view.php:3 |
| 12 | Admin (Cms) - cms_menu_api.php | /admin/api/cms/cms_menu_api.php | **SUCCESS** | Handled Response |
| 13 | Admin (Cms) - get_content.php | /admin/api/cms/get_content.php | **SUCCESS** | App Error: Unknown |
| 14 | Admin (Cms) - list_menus.php | /admin/api/cms/list_menus.php | **SUCCESS** | Valid JSON |
| 15 | Admin (Cms) - save_content.php | /admin/api/cms/save_content.php | **SUCCESS** | Handled Response |
| 16 | Admin (Cms) - upload_handler.php | /admin/api/cms/upload_handler.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/cms/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/cms/upload_handler.php:3 |
| 17 | Admin (Events) - index.php | /admin/api/events/index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 18 | Admin (Main-image) - ensure_schema.php | /admin/api/main-image/ensure_schema.php | **SUCCESS** | Handled Response |
| 19 | Admin (Main-image) - index.php | /admin/api/main-image/index.php | **SUCCESS** | Valid JSON |
| 20 | Admin (Menu) - delete.php | /admin/api/menu/delete.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/delete.php:13 |
| 21 | Admin (Menu) - get_max_sort_order.php | /admin/api/menu/get_max_sort_order.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/get_max_sort_order.php:14 |
| 22 | Admin (Menu) - list.php | /admin/api/menu/list.php | **SUCCESS** | Valid JSON |
| 23 | Admin (Menu) - list_one.php | /admin/api/menu/list_one.php | **SUCCESS** | App Error: 데이터베이스 오류가 발생했습니다: SQLSTATE[42S02]: Base table or view not found: 1146 Table 'plant.menus' doesn't exist |
| 24 | Admin (Menu) - top_levels.php | /admin/api/menu/top_levels.php | **SUCCESS** | Handled Response |
| 25 | Admin (Menu) - update.php | /admin/api/menu/update.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/update.php:13 |
| 26 | Admin (Menu) - write.php | /admin/api/menu/write.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/write.php:13 |
| 27 | Admin (Plants) - create.php | /admin/api/plants/create.php | **SUCCESS** | Handled Response |
| 28 | Admin (Plants) - delete.php | /admin/api/plants/delete.php | **SUCCESS** | Handled Response |
| 29 | Admin (Plants) - ensure_schema.php | /admin/api/plants/ensure_schema.php | **SUCCESS** | Handled Response |
| 30 | Admin (Plants) - get.php | /admin/api/plants/get.php | **SUCCESS** | Valid JSON |
| 31 | Admin (Plants) - import_csv.php | /admin/api/plants/import_csv.php | **SUCCESS** | Handled Response |
| 32 | Admin (Plants) - lastest.php | /admin/api/plants/lastest.php | **SUCCESS** | Handled Response |
| 33 | Admin (Plants) - list.php | /admin/api/plants/list.php | **SUCCESS** | Valid JSON |
| 34 | Admin (Plants) - temp_delete_photos.php | /admin/api/plants/temp_delete_photos.php | **SUCCESS** | Handled Response |
| 35 | Admin (Plants) - update.php | /admin/api/plants/update.php | **SUCCESS** | Handled Response |
| 36 | Admin (Popups) - index.php | /admin/api/popups/index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 37 | Admin (Reservation) - create.php | /admin/api/reservation/create.php | **SUCCESS** | Handled Response |
| 38 | Admin (Reservation) - ensure_schema.php | /admin/api/reservation/ensure_schema.php | **SUCCESS** | Handled Response |
| 39 | Admin (Reservation) - export_excel.php | /admin/api/reservation/export_excel.php | **SUCCESS** | HTML Output |
| 40 | Admin (Reservation) - export_pdf.php | /admin/api/reservation/export_pdf.php | **SUCCESS** | HTML Output |
| 41 | Admin (Reservation) - bulk_public_import.php | /admin/api/reservation/holidays/bulk_public_import.php | **SUCCESS** | Handled Response |
| 42 | Admin (Reservation) - get.php | /admin/api/reservation/holidays/get.php | **SUCCESS** | Valid JSON |
| 43 | Admin (Reservation) - save.php | /admin/api/reservation/holidays/save.php | **SUCCESS** | Handled Response |
| 44 | Admin (Reservation) - seed_from_file.php | /admin/api/reservation/holidays/seed_from_file.php | **SUCCESS** | Handled Response |
| 45 | Admin (Reservation) - seed_mondays.php | /admin/api/reservation/holidays/seed_mondays.php | **SUCCESS** | Handled Response |
| 46 | Admin (Reservation) - seed_mondays_2025_2035.php | /admin/api/reservation/holidays/seed_mondays_2025_2035.php | **SUCCESS** | Handled Response |
| 47 | Admin (Reservation) - status.php | /admin/api/reservation/holidays/status.php | **SUCCESS** | Valid JSON |
| 48 | Admin (Reservation) - toggle_date.php | /admin/api/reservation/holidays/toggle_date.php | **SUCCESS** | Handled Response |
| 49 | Admin (Reservation) - holidays_create.php | /admin/api/reservation/holidays_create.php | **SUCCESS** | Handled Response |
| 50 | Admin (Reservation) - holidays_delete.php | /admin/api/reservation/holidays_delete.php | **SUCCESS** | Handled Response |
| 51 | Admin (Reservation) - holidays_list.php | /admin/api/reservation/holidays_list.php | **SUCCESS** | Valid JSON |
| 52 | Admin (Reservation) - list.php | /admin/api/reservation/list.php | **SUCCESS** | Valid JSON |
| 53 | Admin (Reservation) - month_overview.php | /admin/api/reservation/month_overview.php | **SUCCESS** | Valid JSON |
| 54 | Admin (Reservation) - pricing_base_delete.php | /admin/api/reservation/pricing_base_delete.php | **SUCCESS** | Handled Response |
| 55 | Admin (Reservation) - pricing_base_get.php | /admin/api/reservation/pricing_base_get.php | **SUCCESS** | Valid JSON |
| 56 | Admin (Reservation) - pricing_base_save.php | /admin/api/reservation/pricing_base_save.php | **SUCCESS** | Handled Response |
| 57 | Admin (Reservation) - pricing_delete.php | /admin/api/reservation/pricing_delete.php | **SUCCESS** | Handled Response |
| 58 | Admin (Reservation) - pricing_get.php | /admin/api/reservation/pricing_get.php | **SUCCESS** | Valid JSON |
| 59 | Admin (Reservation) - pricing_item_delete.php | /admin/api/reservation/pricing_item_delete.php | **SUCCESS** | Handled Response |
| 60 | Admin (Reservation) - pricing_item_save.php | /admin/api/reservation/pricing_item_save.php | **SUCCESS** | Handled Response |
| 61 | Admin (Reservation) - pricing_items_get.php | /admin/api/reservation/pricing_items_get.php | **SUCCESS** | Valid JSON |
| 62 | Admin (Reservation) - pricing_set.php | /admin/api/reservation/pricing_set.php | **SUCCESS** | Handled Response |
| 63 | Admin (Reservation) - reservations_by_date.php | /admin/api/reservation/reservations_by_date.php | **SUCCESS** | Handled Response |
| 64 | Admin (Reservation) - timeslots_apply_range.php | /admin/api/reservation/timeslots_apply_range.php | **SUCCESS** | Handled Response |
| 65 | Admin (Reservation) - timeslots_get.php | /admin/api/reservation/timeslots_get.php | **SUCCESS** | Valid JSON |
| 66 | Admin (Reservation) - timeslots_reseed.php | /admin/api/reservation/timeslots_reseed.php | **SUCCESS** | Handled Response |
| 67 | Admin (Reservation) - timeslots_seed.php | /admin/api/reservation/timeslots_seed.php | **SUCCESS** | Handled Response |
| 68 | Admin (Reservation) - timeslots_set.php | /admin/api/reservation/timeslots_set.php | **SUCCESS** | Handled Response |
| 69 | Admin (Reservation) - update_status.php | /admin/api/reservation/update_status.php | **SUCCESS** | App Error: 잘못된 요청 |
| 70 | Admin (Reservation) - weekly_get.php | /admin/api/reservation/weekly_get.php | **SUCCESS** | Valid JSON |
| 71 | Admin (Reservation) - weekly_update.php | /admin/api/reservation/weekly_update.php | **SUCCESS** | Handled Response |
| 72 | Front (Announcement) - get_one.php | /front/api/announcement/get_one.php | **SUCCESS** | App Error: id 필요 |
| 73 | Front (Announcement) - lastest.php | /front/api/announcement/lastest.php | **SUCCESS** | Handled Response |
| 74 | Front (Announcement) - list.php | /front/api/announcement/list.php | **SUCCESS** | Valid JSON |
| 75 | Front (Care) - files.php | /front/api/care/files.php | **SUCCESS** | Handled Response |
| 76 | Front (Care) - get_one.php | /front/api/care/get_one.php | **SUCCESS** | App Error: id 필요 |
| 77 | Front (Care) - lastest.php | /front/api/care/lastest.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/front/api/care/../../admin/config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/front/api/care/lastest.php:2 |
| 78 | Front (Care) - list.php | /front/api/care/list.php | **SUCCESS** | Valid JSON |
| 79 | Front (Hero) - list.php | /front/api/hero/list.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/front/api/hero/../../admin/config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/front/api/hero/list.php:2 |
| 80 | Front (Notice) - get_one.php | /front/api/notice/get_one.php | **SUCCESS** | App Error: id 필요 |
| 81 | Front (Notice) - lastest.php | /front/api/notice/lastest.php | **SUCCESS** | Handled Response |
| 82 | Front (Notice) - list.php | /front/api/notice/list.php | **SUCCESS** | Valid JSON |
| 83 | Front (Plants) - lastest.php | /front/api/plants/lastest.php | **SUCCESS** | Handled Response |
| 84 | Front (Plants) - list.php | /front/api/plants/list.php | **SUCCESS** | Valid JSON |
| 85 | Front (Reservation) - create.php | /front/api/reservation/create.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/front/api/reservation/../../admin/config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/front/api/reservation/create.php:2 |
| 86 | Front (Reservation) - get_one.php | /front/api/reservation/get_one.php | **SUCCESS** | App Error: id 필요 |
| 87 | Front (Reservation) - lastest.php | /front/api/reservation/lastest.php | **SUCCESS** | Handled Response |
| 88 | Front (Reservation) - list.php | /front/api/reservation/list.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/front/api/reservation/../../admin/config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/front/api/reservation/list.php:2 |
| 89 | Front (Reservation) - timeslots.php | /front/api/reservation/timeslots.php | **SUCCESS** | Handled Response |
| 90 | Front (Uservote) - save.php | /front/api/uservote/save.php | **SUCCESS** | Handled Response |
| 91 | Front (Uservote) - stats.php | /front/api/uservote/stats.php | **SUCCESS** | Handled Response |
