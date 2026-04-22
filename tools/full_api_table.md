| ID | 구분 | 테스트 항목 | 결과 | 비고 |
|:---:|:---:|:---|:---|:---:|
| 1 | Admin (Banners) | index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 2 | Admin (Board) | create.php | **SUCCESS** | Handled Response |
| 3 | Admin (Board) | crop_thumbnail.php | **SUCCESS** | Handled Response |
| 4 | Admin (Board) | delete.php | **SUCCESS** | Handled Response |
| 5 | Admin (Board) | list.php | **SUCCESS** | Valid JSON |
| 6 | Admin (Board) | register_youtube.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/board/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/board/register_youtube.php:6 |
| 7 | Admin (Board) | rss.php | **FAIL** | Invalid Output |
| 8 | Admin (Board) | save_attachments.php | **SUCCESS** | Handled Response |
| 9 | Admin (Board) | update.php | **SUCCESS** | Handled Response |
| 10 | Admin (Board) | upload.php | **SUCCESS** | Handled Response |
| 11 | Admin (Board) | view.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/board/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/board/view.php:3 |
| 12 | Admin (Boards) | index.php | **SUCCESS** | App Error: Method Not Allowed |
| 13 | Admin (Cms) | cms_menu_api.php | **SUCCESS** | Handled Response |
| 14 | Admin (Cms) | get_content.php | **SUCCESS** | App Error: Unknown |
| 15 | Admin (Cms) | list_menus.php | **SUCCESS** | Valid JSON |
| 16 | Admin (Cms) | save_content.php | **SUCCESS** | Handled Response |
| 17 | Admin (Cms) | upload_handler.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/cms/../../../config/Database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/cms/upload_handler.php:3 |
| 18 | Admin (Edu) | apply_create.php | **SUCCESS** | Handled Response |
| 19 | Admin (Edu) | apply_list.php | **SUCCESS** | App Error: Unknown |
| 20 | Admin (Edu) | create.php | **SUCCESS** | Handled Response |
| 21 | Admin (Edu) | delete.php | **SUCCESS** | Handled Response |
| 22 | Admin (Edu) | ensure_schema.php | **SUCCESS** | Handled Response |
| 23 | Admin (Edu) | get.php | **SUCCESS** | App Error: Unknown |
| 24 | Admin (Edu) | list.php | **SUCCESS** | Valid JSON |
| 25 | Admin (Edu) | rounds_delete.php | **SUCCESS** | Handled Response |
| 26 | Admin (Edu) | rounds_list.php | **SUCCESS** | App Error: Unknown |
| 27 | Admin (Edu) | rounds_upsert.php | **SUCCESS** | Handled Response |
| 28 | Admin (Edu) | update.php | **SUCCESS** | Handled Response |
| 29 | Admin (Events) | index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 30 | Admin (Index.php) | index.php | **SUCCESS** | App Error: 요청하신 리소스를 찾을 수 없습니다. |
| 31 | Admin (Main-image) | ensure_schema.php | **SUCCESS** | Handled Response |
| 32 | Admin (Main-image) | index.php | **SUCCESS** | Valid JSON |
| 33 | Admin (Menu) | delete.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/delete.php:13 |
| 34 | Admin (Menu) | get_max_sort_order.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/get_max_sort_order.php:14 |
| 35 | Admin (Menu) | list.php | **SUCCESS** | Valid JSON |
| 36 | Admin (Menu) | list_one.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/list_one.php:13 |
| 37 | Admin (Menu) | top_levels.php | **SUCCESS** | Handled Response |
| 38 | Admin (Menu) | update.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/update.php:13 |
| 39 | Admin (Menu) | write.php | **FAIL** | PHP Fatal Error: PHP Fatal error:  Uncaught Error: Failed opening required '/home/plant/html/admin/api/menu/../../../config/database.php' (include_path='.:/usr/share/php') in /home/plant/html/admin/api/menu/write.php:13 |
| 40 | Admin (Plants) | create.php | **SUCCESS** | Handled Response |
| 41 | Admin (Plants) | delete.php | **SUCCESS** | Handled Response |
| 42 | Admin (Plants) | ensure_schema.php | **SUCCESS** | Handled Response |
| 43 | Admin (Plants) | get.php | **SUCCESS** | Valid JSON |
| 44 | Admin (Plants) | import_csv.php | **SUCCESS** | Handled Response |
| 45 | Admin (Plants) | lastest.php | **SUCCESS** | Handled Response |
| 46 | Admin (Plants) | list.php | **SUCCESS** | Valid JSON |
| 47 | Admin (Plants) | temp_delete_photos.php | **SUCCESS** | Handled Response |
| 48 | Admin (Plants) | update.php | **SUCCESS** | Handled Response |
| 49 | Admin (Popups) | index.php | **SUCCESS** | App Error: 인증이 필요합니다. |
| 50 | Admin (Reservation) | create.php | **SUCCESS** | Handled Response |
| 51 | Admin (Reservation) | ensure_schema.php | **SUCCESS** | Handled Response |
| 52 | Admin (Reservation) | export_excel.php | **SUCCESS** | HTML Output |
| 53 | Admin (Reservation) | export_pdf.php | **SUCCESS** | HTML Output |
| 54 | Admin (Reservation) | bulk_public_import.php | **SUCCESS** | Handled Response |
| 55 | Admin (Reservation) | get.php | **SUCCESS** | Valid JSON |
| 56 | Admin (Reservation) | save.php | **SUCCESS** | Handled Response |
| 57 | Admin (Reservation) | seed_from_file.php | **SUCCESS** | Handled Response |
| 58 | Admin (Reservation) | seed_mondays.php | **SUCCESS** | Handled Response |
| 59 | Admin (Reservation) | seed_mondays_2025_2035.php | **SUCCESS** | Handled Response |
| 60 | Admin (Reservation) | status.php | **SUCCESS** | Valid JSON |
| 61 | Admin (Reservation) | toggle_date.php | **SUCCESS** | Handled Response |
| 62 | Admin (Reservation) | holidays_create.php | **SUCCESS** | Handled Response |
| 63 | Admin (Reservation) | holidays_delete.php | **SUCCESS** | Handled Response |
| 64 | Admin (Reservation) | holidays_list.php | **SUCCESS** | Valid JSON |
| 65 | Admin (Reservation) | list.php | **SUCCESS** | Valid JSON |
| 66 | Admin (Reservation) | month_overview.php | **SUCCESS** | Valid JSON |
| 67 | Admin (Reservation) | pricing_base_delete.php | **SUCCESS** | Handled Response |
| 68 | Admin (Reservation) | pricing_base_get.php | **SUCCESS** | Valid JSON |
| 69 | Admin (Reservation) | pricing_base_save.php | **SUCCESS** | Handled Response |
| 70 | Admin (Reservation) | pricing_delete.php | **SUCCESS** | Handled Response |
| 71 | Admin (Reservation) | pricing_get.php | **SUCCESS** | Valid JSON |
| 72 | Admin (Reservation) | pricing_item_delete.php | **SUCCESS** | Handled Response |
| 73 | Admin (Reservation) | pricing_item_save.php | **SUCCESS** | Handled Response |
| 74 | Admin (Reservation) | pricing_items_get.php | **SUCCESS** | Valid JSON |
| 75 | Admin (Reservation) | pricing_set.php | **SUCCESS** | Handled Response |
| 76 | Admin (Reservation) | reservations_by_date.php | **SUCCESS** | Handled Response |
| 77 | Admin (Reservation) | timeslots_apply_range.php | **SUCCESS** | Handled Response |
| 78 | Admin (Reservation) | timeslots_get.php | **SUCCESS** | Valid JSON |
| 79 | Admin (Reservation) | timeslots_reseed.php | **SUCCESS** | Handled Response |
| 80 | Admin (Reservation) | timeslots_seed.php | **SUCCESS** | Handled Response |
| 81 | Admin (Reservation) | timeslots_set.php | **SUCCESS** | Handled Response |
| 82 | Admin (Reservation) | update_status.php | **SUCCESS** | App Error: 잘못된 요청 |
| 83 | Admin (Reservation) | weekly_get.php | **SUCCESS** | Valid JSON |
| 84 | Admin (Reservation) | weekly_update.php | **SUCCESS** | Handled Response |
