<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RolePermissionMenu
{
    public static function sections()
    {
        $order = array_keys(self::catalog());
        try {
            $saved = SiteMenu::sideOrder();
            if (is_array($saved) && count($saved) > 0) {
                $order = $saved;
            }
        } catch (\Throwable $e) {
        }

        $sections = self::arrange($order);
        try {
            $sections = self::followSavedItems($sections);
        } catch (\Throwable $e) {
        }

        return $sections;
    }

    protected static function followSavedItems(array $sections)
    {
        $maps = [
            'setting' => [SiteMenu::settingsOrder(), [
                'notification' => 'send_notification',
                'warehouse' => 'warehouse',
                'customer-group' => 'customer_group',
                'brand' => 'brand',
                'unit' => 'unit',
                'currency' => 'currency',
                'tax' => 'tax',
                'backup-database' => 'backup_database',
                'empty-database' => 'empty_database',
                'general-setting' => 'general_setting',
                'activity-logs' => 'activity-logs',
                'env-setting' => 'env_setting',
                'mail-setting' => 'mail_setting',
                'reward-point-setting' => 'reward_point_setting',
                'pos-setting' => 'pos_setting',
            ]],
            'people' => [SiteMenu::peopleOrder(), [
                'customer-list' => 'customers-index',
                'user-list' => 'users-index',
                'biller-list' => 'billers-index',
            ]],
            'whatsapp' => [SiteMenu::whatsappOrder(), [
                'settings' => 'whatsapp-settings',
                'conversations' => 'whatsapp.conversations',
                'leads' => 'whatsapp-leads',
                'groups' => 'whatsapp-groups',
                'attendance' => 'whatsapp-attendance',
                'documents' => 'whatsapp-documents',
                'assistant' => 'whatsapp-assistant',
                'brief' => 'whatsapp-brief',
                'people' => 'whatsapp-people',
            ]],
        ];
        foreach ($sections as $index => $section) {
            $key = $section['key'];
            if (! isset($maps[$key])) {
                continue;
            }
            $sections[$index] = self::sortItems($section, $maps[$key][0], $maps[$key][1]);
        }

        return $sections;
    }

    protected static function sortItems(array $section, array $order, array $nameByMenuKey)
    {
        $byName = [];
        foreach ($section['items'] as $item) {
            $byName[$item['name']] = $item;
        }
        $sorted = [];
        $used = [];
        foreach ($order as $menuKey) {
            if (! isset($nameByMenuKey[$menuKey])) {
                continue;
            }
            $name = $nameByMenuKey[$menuKey];
            if (! isset($byName[$name]) || isset($used[$name])) {
                continue;
            }
            $sorted[] = $byName[$name];
            $used[$name] = true;
        }
        foreach ($section['items'] as $item) {
            if (isset($used[$item['name']])) {
                continue;
            }
            $sorted[] = $item;
        }
        $section['items'] = $sorted;

        return $section;
    }

    public static function arrange(array $order)
    {
        $catalog = self::catalog();
        $sections = [];
        $used = [];
        foreach ($order as $key) {
            if (! isset($catalog[$key]) || isset($used[$key])) {
                continue;
            }
            $sections[] = $catalog[$key];
            $used[$key] = true;
        }
        foreach ($catalog as $key => $section) {
            if (isset($used[$key])) {
                continue;
            }
            $sections[] = $section;
        }

        return $sections;
    }

    public static function names()
    {
        $names = [];
        foreach (self::catalog() as $section) {
            foreach ($section['items'] as $item) {
                $names[$item['name']] = true;
            }
        }

        return array_keys($names);
    }

    /**
     * A child shows when it is ticked.
     * An older role that only has the menu permission still sees every child.
     */
    public static function holdsAny(array $held, array $names)
    {
        foreach ($names as $name) {
            if (in_array($name, $held, true)) {
                return true;
            }
        }

        return false;
    }

    public static function visible(array $held, $name, $legacy, array $siblings)
    {
        if (in_array($name, $held, true)) {
            return true;
        }
        if ($legacy === null || $legacy === '' || ! in_array($legacy, $held, true)) {
            return false;
        }
        foreach ($siblings as $sibling) {
            if ($sibling !== $legacy && in_array($sibling, $held, true)) {
                return false;
            }
        }

        return true;
    }

    public static function apply(Role $role, Request $request)
    {
        self::ensureGuard($role);
        $sections = self::sections();
        $heads = array_map('strval', (array) $request->input('section_all', []));
        $wanted = [];
        foreach ($sections as $index => $section) {
            $wholeMenu = in_array((string) $index, $heads, true);
            foreach ($section['items'] as $item) {
                if ($wholeMenu || $request->has($item['name'])) {
                    $wanted[$item['name']] = true;
                }
            }
        }
        self::write($role, $wanted);
        self::linkUsers($role);
        self::forget();
    }

    public static function ensureGuard(Role $role)
    {
        if ((string) $role->guard_name === 'web') {
            return;
        }
        $role->guard_name = 'web';
        $role->save();
    }

    public static function linkUsers(Role $role)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('users') || ! \Illuminate\Support\Facades\Schema::hasTable('model_has_roles')) {
            return;
        }
        $ids = DB::table('users')->where('role_id', $role->id)->pluck('id');
        foreach ($ids as $id) {
            $linked = DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('model_id', $id)
                ->where('model_type', \App\User::class)
                ->exists();
            if ($linked) {
                continue;
            }
            DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => \App\User::class,
                'model_id' => $id,
            ]);
        }
    }

    protected static function write(Role $role, array $wanted)
    {
        $now = date('Y-m-d H:i:s');
        $catalog = self::names();
        $ids = [];
        foreach ($catalog as $name) {
            $id = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
            if (! $id) {
                $id = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $ids[$name] = (int) $id;
        }
        DB::table('role_has_permissions')
            ->where('role_id', $role->id)
            ->whereIn('permission_id', array_values($ids))
            ->delete();
        $rows = [];
        foreach ($wanted as $name => $on) {
            if (empty($ids[$name])) {
                continue;
            }
            $rows[] = [
                'permission_id' => $ids[$name],
                'role_id' => $role->id,
            ];
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('role_has_permissions')->insert($chunk);
        }
    }

    protected static function forget()
    {
        try {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
        }
    }

    protected static function catalog()
    {
        return [
            'dashboard' => self::section('dashboard', 'Dashboard', [
                ['Dashboard', 'dashboard'],
            ]),
            'site-content' => self::section('site-content', 'Site Content', [
                ['Site Content', 'site-content'],
            ]),
            'leaders' => self::section('leaders', 'About Us Leaders', [
                ['About Us Leaders', 'leaders'],
            ]),
            'reviews' => self::section('reviews', 'Reviews', [
                ['Reviews', 'reviews'],
            ]),
            'antivirus' => self::section('antivirus', 'Antivirus', [
                ['Antivirus', 'antivirus'],
            ]),
            'product' => self::section('product', 'Product', [
                ['Product List', 'products-index'],
                ['Add Product', 'products-add'],
                ['Edit Product', 'products-edit'],
                ['Delete Product', 'products-delete'],
                ['Category', 'category'],
                ['Print Barcode', 'print_barcode'],
                ['Adjustment List', 'adjustment'],
                ['Stock Count', 'stock_count'],
                ['Search all products', 'search_all_products'],
                ['Star product', 'star_product'],
                ['Search on click', 'search_on_click'],
                ['Price change', 'price-change'],
                ['Multiple batch', 'multiple_batch'],
                ['Zero stock', 'zero_stock'],
            ]),
            'purchase' => self::section('purchase', 'Purchase', [
                ['Purchase List', 'purchases-index'],
                ['Add Purchase', 'purchases-add'],
                ['Edit Purchase', 'purchases-edit'],
                ['Delete Purchase', 'purchases-delete'],
            ]),
            'sale' => self::section('sale', 'Sale', [
                ['Sale List', 'sales-index'],
                ['Add Sale', 'sales-add'],
                ['Edit Sale', 'sales-edit'],
                ['Delete Sale', 'sales-delete'],
                ['Gift Card', 'gift_card'],
                ['Coupon', 'coupon'],
                ['Delivery', 'delivery'],
                ['Today Sale', 'today_sale'],
                ['Today Profit', 'today_profit'],
            ]),
            'booking' => self::section('booking', 'Rental Module', [
                ['Rental Module', 'booking_module'],
                ['Booking List', 'booking_index'],
                ['Create Booking', 'booking_create'],
                ['Edit Booking', 'booking_edit'],
                ['Delete Booking', 'booking_delete'],
                ['Return', 'booking_return'],
                ['Booking Calendar', 'booking_report'],
                ['Awaiting Signature', 'booking_awaiting_signature'],
                ['Pending Review', 'booking_pending_review'],
                ['Signed Contracts', 'booking_signed_contracts'],
                ['Goods Received', 'booking_goods_received'],
                ['Approve Contract', 'booking_contract_approve'],
            ]),
            'events' => self::section('events', 'Events', [
                ['Events', 'events_module'],
                ['View', 'events.view'],
                ['Create', 'events.create'],
                ['Edit', 'events.update'],
                ['Delete', 'events.delete'],
                ['Approve', 'events.approve'],
                ['Workforce', 'events.manage_workforce'],
                ['Budget', 'events.manage_budget'],
                ['Change status', 'events.change_status'],
                ['Publication', 'events.manage_publication'],
                ['Publish', 'events.publish'],
                ['Unpublish', 'events.unpublish'],
                ['Settings', 'events.settings'],
                ['View workers', 'event_workers.view'],
                ['Create workers', 'event_workers.create'],
                ['Edit workers', 'event_workers.update'],
                ['View contracts', 'event_contracts.view'],
                ['Create contracts', 'event_contracts.create'],
                ['Send contracts', 'event_contracts.send'],
                ['Approve contracts', 'event_contracts.approve'],
                ['View reminders', 'event_reminders.view'],
                ['Create reminders', 'event_reminders.create'],
                ['Send reminders', 'event_reminders.send'],
                ['View timesheets', 'event_timesheets.view'],
                ['Manage timesheets', 'event_timesheets.manage'],
                ['Approve timesheets', 'event_timesheets.approve'],
                ['View payments', 'event_payments.view'],
                ['Create payments', 'event_payments.create'],
                ['Approve payments', 'event_payments.approve'],
            ]),
            'invitations' => self::section('invitations', 'Digital Invitations', [
                ['Invitations', 'invitations_module'],
                ['Categories', 'online_invitation_category'],
                ['Templates', 'online_invitation_template'],
                ['Events', 'online_invitation_event'],
                ['Send invitations', 'online_invitation_send_invitation'],
                ['Admit guests', 'online_invitation_admit'],
                ['View', 'invitations.view'],
                ['Create', 'invitations.create'],
                ['Edit', 'invitations.edit'],
                ['Delete', 'invitations.delete'],
                ['Check-in', 'invitations.check_in'],
            ]),
            'internship' => self::section('internship', 'Internships', [
                ['Internships', 'internship_module'],
                ['Dashboard', 'internship.dashboard.view'],
                ['Intern portal', 'internship.student'],
                ['View programmes', 'internship.programs.view'],
                ['Create programmes', 'internship.programs.create'],
                ['Edit programmes', 'internship.programs.update'],
                ['Publish programmes', 'internship.programs.publish'],
                ['Archive programmes', 'internship.programs.archive'],
                ['Import programmes', 'internship.programs.import'],
                ['View enrolments', 'internship.enrolments.view'],
                ['Create enrolments', 'internship.enrolments.create'],
                ['Edit enrolments', 'internship.enrolments.update'],
                ['Assign supervisor', 'internship.enrolments.assign_supervisor'],
                ['Pause enrolments', 'internship.enrolments.pause'],
                ['Resume enrolments', 'internship.enrolments.resume'],
                ['View tasks', 'internship.tasks.view'],
                ['Create tasks', 'internship.tasks.create'],
                ['Edit tasks', 'internship.tasks.update'],
                ['Reorder tasks', 'internship.tasks.reorder'],
                ['View submissions', 'internship.submissions.view'],
                ['Grade submissions', 'internship.submissions.grade'],
                ['Request revision', 'internship.submissions.request_revision'],
                ['View reports', 'internship.reports.view'],
                ['Export reports', 'internship.reports.export'],
                ['Retry notifications', 'internship.notifications.retry'],
                ['Settings', 'internship.settings.manage'],
            ]),
            'supervisor' => self::section('supervisor', 'Supervisor', [
                ['Supervise interns', 'internship.supervise'],
            ]),
            'properties' => self::section('properties', 'Properties', [
                ['Properties', 'properties.view'],
            ]),
            'tasks' => self::section('tasks', 'Task Manager', [
                ['Task Manager', 'tasks_module'],
                ['View tasks', 'tasks.view'],
                ['Create task', 'tasks.create'],
                ['Edit task', 'tasks.edit'],
                ['Delete task', 'tasks.delete'],
                ['Task settings', 'tasks.settings'],
            ]),
            'jobs' => self::section('jobs', 'Job Board', [
                ['Job Board', 'jobs_module'],
                ['Interns', 'jobs-applicants'],
                ['Job postings', 'jobs-postings'],
                ['Add job', 'jobs.create'],
                ['Edit job', 'jobs.edit'],
                ['Delete job', 'jobs.delete'],
                ['Add internship', 'jobs-internships'],
                ['All applications', 'jobs-applications'],
                ['Awaiting approval', 'jobs-awaiting'],
                ['Selected', 'jobs-selected'],
                ['Rejected', 'jobs-rejected'],
            ]),
            'hotspot' => self::section('hotspot', 'Hotspot', [
                ['Hotspot', 'hotspot_module'],
                ['Dashboard', 'hotspot-dashboard'],
                ['Locations', 'hotspot-locations'],
                ['Packages', 'hotspot-packages'],
                ['Routers', 'hotspot-routers'],
                ['Sessions', 'hotspot-sessions'],
                ['Vouchers', 'hotspot-vouchers'],
                ['Reports', 'hotspot-reports'],
                ['Setup guide', 'hotspot-guide'],
            ]),
            'contracts' => self::section('contracts', 'Contracts', [
                ['Contracts', 'contracts_module'],
                ['Dashboard', 'contracts-dashboard'],
                ['Contract List', 'contracts-list'],
                ['Awaiting Client Signature', 'contracts-client-sign'],
                ['Awaiting Admin Signature', 'contracts-admin-sign'],
                ['Signed', 'contracts-signed'],
                ['Create Contract', 'contracts.create'],
                ['Edit Contract', 'contracts.edit'],
                ['Delete Contract', 'contracts.delete'],
                ['Templates', 'contracts.templates'],
                ['Clause Library', 'contracts.clauses'],
                ['Reports', 'contracts.report'],
                ['Settings', 'contracts.settings'],
            ]),
            'permissions' => self::section('permissions', 'Permissions', [
                ['Permissions', 'permissions_module'],
                ['Awaiting Approval', 'permissions-awaiting'],
                ['Approved Permissions', 'permissions-approved'],
                ['Denied Permissions', 'permissions-denied'],
                ['Permissions Listings', 'permissions-list'],
            ]),
            'announcements' => self::section('announcements', 'Announcements', [
                ['Announcement list', 'announcement_index'],
                ['Add announcement', 'announcement_add'],
                ['Edit announcement', 'announcement_edit'],
                ['Delete announcement', 'announcement_delete'],
                ['Create SMS', 'create_sms'],
                ['SMS setting', 'sms_setting'],
            ]),
            'whatsapp-dashboard' => self::section('whatsapp-dashboard', 'WhatsApp Dashboard', [
                ['WhatsApp dashboard', 'whatsapp-command'],
            ]),
            'whatsapp' => self::section('whatsapp', 'WhatsApp Hub', [
                ['WhatsApp Hub', 'whatsapp_module'],
                ['Conversations', 'whatsapp.conversations'],
                ['Reply', 'whatsapp.reply'],
                ['View', 'whatsapp.view'],
                ['Manage', 'whatsapp.manage'],
                ['Leads', 'whatsapp-leads'],
                ['Groups', 'whatsapp-groups'],
                ['Attendance', 'whatsapp-attendance'],
                ['Documents', 'whatsapp-documents'],
                ['AI Assistant', 'whatsapp-assistant'],
                ['AI brief', 'whatsapp-brief'],
                ['People I know', 'whatsapp-people'],
                ['Settings', 'whatsapp-settings'],
            ]),
            'courses' => self::section('courses', 'Courses', [
                ['Courses', 'courses_module'],
                ['Course list', 'courses-list'],
                ['Add course', 'courses-add'],
                ['Edit course', 'courses.edit'],
                ['Delete course', 'courses.delete'],
                ['Registrations', 'courses-registrations'],
                ['Invoices', 'courses-invoices'],
                ['Certificates', 'courses-certificates'],
                ['Student progress', 'courses-progress'],
                ['Feedback', 'courses-feedback'],
            ]),
            'timesheets' => self::section('timesheets', 'TimeSheets (Employee)', [
                ['TimeSheets', 'timesheets_module'],
                ['Fill own timesheet', 'timesheets.employee'],
                ['View timesheets', 'timesheets.view'],
            ]),
            'timesheet-admin' => self::section('timesheet-admin', 'TimeSheet Admin', [
                ['Manage timesheets', 'timesheets.manage'],
                ['Admin reports', 'timesheets.admin'],
            ]),
            'shop' => self::section('shop', 'Shops', [
                ['Shop list', 'shops-index'],
                ['Add shop', 'shops-add'],
                ['Edit shop', 'shops-edit'],
                ['Delete shop', 'shops-delete'],
            ]),
            'order' => self::section('order', 'Online Order', [
                ['Order list', 'orders-index'],
                ['Add order', 'orders-add'],
                ['Edit order', 'orders-edit'],
                ['Delete order', 'orders-delete'],
                ['Donation list', 'donations-index'],
                ['Add donation', 'donations-add'],
                ['Edit donation', 'donations-edit'],
                ['Delete donation', 'donations-delete'],
                ['Service list', 'services-index'],
                ['Add service', 'services-add'],
                ['Edit service', 'services-edit'],
                ['Delete service', 'services-delete'],
            ]),
            'payments' => self::section('payments', 'Payments', [
                ['Payments', 'payments-index'],
                ['Add payment', 'payments-add'],
                ['Edit payment', 'payments-edit'],
                ['Delete payment', 'payments-delete'],
                ['Withdrawals', 'payments-payout'],
            ]),
            'letter' => self::section('letter', 'Letters', [
                ['Letters', 'letter_module'],
                ['Categories', 'letter_category'],
                ['Create', 'letter_create'],
                ['Letter list', 'letter_index'],
                ['Edit', 'letter_edit'],
                ['Delete', 'letter_delete'],
                ['Rejected', 'letter_rejected'],
                ['Awaiting edit', 'letter_awaiting_edit'],
                ['Edited', 'letter_edited_index'],
                ['Approve', 'letter_approve'],
                ['Awaiting approve', 'letter_approve_index'],
                ['Sign', 'letter_sign'],
                ['Awaiting sign', 'letter_sign_index'],
                ['Send', 'letter_send'],
                ['Sent', 'letter_send_index'],
                ['Templates', 'letter_template'],
                ['One-time code', 'one_time_otp'],
                ['Forward', 'forward_letter'],
            ]),
            'wealth' => self::section('wealth', 'Wealth Manager', [
                ['View', 'wealth.view'],
                ['Manage', 'wealth.manage'],
                ['View income', 'wealth.income.view'],
                ['Create income', 'wealth.income.create'],
                ['Edit income', 'wealth.income.edit'],
                ['View expenses', 'wealth.expenses.view'],
                ['Create wealth expenses', 'wealth.expenses.create'],
                ['Edit wealth expenses', 'wealth.expenses.edit'],
                ['Create expenses', 'expenses-add'],
                ['Edit expenses', 'expenses-edit'],
                ['Delete expenses', 'expenses-delete'],
                ['Expense list', 'expenses-index'],
                ['Expense categories', 'expense_categories'],
                ['View programs', 'wealth.programs.view'],
                ['Manage programs', 'wealth.programs.manage'],
                ['View investments', 'wealth.investments.view'],
                ['Manage investments', 'wealth.investments.manage'],
                ['View charity', 'wealth.charity.view'],
                ['Manage charity', 'wealth.charity.manage'],
                ['Reports', 'wealth.reports.view'],
                ['Settings', 'wealth.settings.manage'],
            ]),
            'quotation' => self::section('quotation', 'Quotation', [
                ['Quotation list', 'quotes-index'],
                ['Add quotation', 'quotes-add'],
                ['Edit quotation', 'quotes-edit'],
                ['Delete quotation', 'quotes-delete'],
            ]),
            'assets' => self::section('assets', 'Fixed Assets', [
                ['Fixed assets', 'fixed_assets'],
                ['Asset list', 'asset-index'],
                ['Add asset', 'asset-add'],
                ['Edit asset', 'asset-edit'],
                ['Delete asset', 'asset-delete'],
                ['Asset type', 'asset-type-index'],
                ['Add asset type', 'asset-type-add'],
                ['Edit asset type', 'asset-type-edit'],
                ['Delete asset type', 'asset-type-delete'],
                ['Donor', 'donor-index'],
                ['Add donor', 'donor-add'],
                ['Edit donor', 'donor-edit'],
                ['Delete donor', 'donor-delete'],
                ['Station', 'station-index'],
                ['Add station', 'station-add'],
                ['Edit station', 'station-edit'],
                ['Delete station', 'station-delete'],
                ['Region', 'region-index'],
                ['Add region', 'region-add'],
                ['Edit region', 'region-edit'],
                ['Delete region', 'region-delete'],
                ['Activity', 'activity-index'],
                ['Add activity', 'activity-add'],
                ['Edit activity', 'activity-edit'],
                ['Delete activity', 'activity-delete'],
                ['Asset expense', 'asset-expense-index'],
                ['Add asset expense', 'asset-expense-add'],
                ['Edit asset expense', 'asset-expense-edit'],
                ['Delete asset expense', 'asset-expense-delete'],
                ['Sell asset', 'asset-sale'],
                ['Transfer asset', 'asset-transfer'],
                ['Dispose asset', 'asset-disppose'],
                ['Asset report', 'fixed_assets_report'],
            ]),
            'transfer' => self::section('transfer', 'Transfer', [
                ['Transfer list', 'transfers-index'],
                ['Add transfer', 'transfers-add'],
                ['Edit transfer', 'transfers-edit'],
                ['Delete transfer', 'transfers-delete'],
            ]),
            'return' => self::section('return', 'Return', [
                ['Sale return', 'returns-index'],
                ['Add sale return', 'returns-add'],
                ['Edit sale return', 'returns-edit'],
                ['Delete sale return', 'returns-delete'],
                ['Purchase return', 'purchase-return-index'],
                ['Add purchase return', 'purchase-return-add'],
                ['Edit purchase return', 'purchase-return-edit'],
                ['Delete purchase return', 'purchase-return-delete'],
            ]),
            'account' => self::section('account', 'Accounting', [
                ['Account', 'account-index'],
                ['Money transfer', 'money-transfer'],
                ['Balance sheet', 'balance-sheet'],
                ['Account statement', 'account-statement'],
                ['Journal entry', 'JE-method'],
            ]),
            'hrm' => self::section('hrm', 'HRM', [
                ['HRM', 'hrm'],
                ['Department', 'department'],
                ['Employee list', 'employees-index'],
                ['Add employee', 'employees-add'],
                ['Edit employee', 'employees-edit'],
                ['Delete employee', 'employees-delete'],
                ['Attendance', 'attendance'],
                ['Payroll', 'payroll'],
                ['Holiday', 'holiday'],
                ['HRM setting', 'hrm_setting'],
            ]),
            'people' => self::section('people', 'People', [
                ['Customer list', 'customers-index'],
                ['Add customer', 'customers-add'],
                ['Edit customer', 'customers-edit'],
                ['Delete customer', 'customers-delete'],
                ['User list', 'users-index'],
                ['Add user', 'users-add'],
                ['Edit user', 'users-edit'],
                ['Delete user', 'users-delete'],
                ['Biller list', 'billers-index'],
                ['Add biller', 'billers-add'],
                ['Edit biller', 'billers-edit'],
                ['Delete biller', 'billers-delete'],
                ['Supplier list', 'suppliers-index'],
                ['Add supplier', 'suppliers-add'],
                ['Edit supplier', 'suppliers-edit'],
                ['Delete supplier', 'suppliers-delete'],
            ]),
            'report' => self::section('report', 'Reports', [
                ['Summary Report', 'profit-loss'],
                ['Best Seller', 'best-seller'],
                ['Daily Sale', 'daily-sale'],
                ['Monthly Sale', 'monthly-sale'],
                ['Daily Purchase', 'daily-purchase'],
                ['Monthly Purchase', 'monthly-purchase'],
                ['Product Report', 'product-report'],
                ['Payment Report', 'payment-report'],
                ['Purchase Report', 'purchase-report'],
                ['Sale Report', 'sale-report'],
                ['Warehouse Report', 'warehouse-report'],
                ['Warehouse Stock Chart', 'warehouse-stock-report'],
                ['Product Quantity Alert', 'product-qty-alert'],
                ['User Report', 'user-report'],
                ['Customer Report', 'customer-report'],
                ['Supplier Report', 'supplier-report'],
                ['Due Report', 'due-report'],
                ['Average Report', 'average-report'],
            ]),
            'setting' => self::section('setting', 'Settings', [
                ['Send notification', 'send_notification'],
                ['Warehouse', 'warehouse'],
                ['Customer group', 'customer_group'],
                ['Brand', 'brand'],
                ['Unit', 'unit'],
                ['Currency', 'currency'],
                ['Tax', 'tax'],
                ['General setting', 'general_setting'],
                ['Activity logs', 'activity-logs'],
                ['Env setting', 'env_setting'],
                ['Mail setting', 'mail_setting'],
                ['POS setting', 'pos_setting'],
                ['Reward point setting', 'reward_point_setting'],
                ['Backup database', 'backup_database'],
                ['Empty database', 'empty_database'],
                ['Developed by', 'developed_by'],
            ]),
            'travel' => self::section('travel', 'TRAVEL', [
                ['Travel', 'travel_module'],
                ['Admin', 'travel-admin'],
                ['Dispatch', 'travel-dispatch'],
                ['Counter', 'travel-counter'],
                ['Parcels', 'travel-parcels'],
                ['Finance', 'travel-finance'],
            ]),
            'subscriptions' => self::section('subscriptions', 'Subscriptions', [
                ['Subscriptions', 'subscriptions'],
            ]),
            'gbhs' => self::section('gbhs', 'GBHS Kumbo', [
                ['GBHS Kumbo', 'gbhs_module'],
            ]),
            'mix' => self::section('mix', 'Mix & Master', [
                ['Mix & Master', 'mix_module'],
            ]),
        ];
    }

    protected static function section($key, $title, array $pairs)
    {
        $items = [];
        foreach ($pairs as $pair) {
            $items[] = ['label' => $pair[0], 'name' => $pair[1]];
        }

        return ['key' => $key, 'title' => $title, 'items' => $items];
    }
}
