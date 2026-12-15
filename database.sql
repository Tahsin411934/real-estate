-- BuildSelf Part 1: projects and property inventory.
-- Run once against an existing Laravel database after php artisan migrate.
-- Requires the Laravel users and projects migrations, including the project showcase migration.
-- Back up the target before importing. DDL auto-commits in MySQL/MariaDB.
-- Laravel migrations own projects and project_images. This SQL installs the remaining ERP tables.

CREATE TABLE IF NOT EXISTS buildings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(32) NOT NULL,
    name VARCHAR(160) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_buildings_project_code (project_id, code),
    UNIQUE KEY uq_buildings_project_id (project_id, id),
    CONSTRAINT fk_buildings_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS building_floors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    building_id BIGINT UNSIGNED NOT NULL,
    level SMALLINT NOT NULL,
    label VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_floors_building_level (building_id, level),
    UNIQUE KEY uq_floors_project_id (project_id, id),
    KEY ix_floors_project_building (project_id, building_id),
    CONSTRAINT fk_floors_project_building FOREIGN KEY (project_id, building_id)
        REFERENCES buildings (project_id, id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS properties (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    building_floor_id BIGINT UNSIGNED NULL,
    code VARCHAR(40) NOT NULL,
    type VARCHAR(16) NOT NULL,
    area_sqft DECIMAL(12,2) NOT NULL,
    bedrooms TINYINT UNSIGNED NULL,
    bathrooms TINYINT UNSIGNED NULL,
    asking_price DECIMAL(16,2) NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'available',
    status_changed_by_user_id BIGINT UNSIGNED NULL,
    status_change_reason VARCHAR(255) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_properties_project_code (project_id, code),
    KEY ix_properties_project_status_type (project_id, status, type),
    KEY ix_properties_project_floor (project_id, building_floor_id),
    KEY ix_properties_status_actor (status_changed_by_user_id),
    CONSTRAINT fk_properties_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_properties_project_floor FOREIGN KEY (project_id, building_floor_id)
        REFERENCES building_floors (project_id, id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_properties_status_actor FOREIGN KEY (status_changed_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT chk_properties_type_floor CHECK (
        (type = 'flat' AND building_floor_id IS NOT NULL)
        OR (type = 'land' AND building_floor_id IS NULL AND bedrooms IS NULL AND bathrooms IS NULL)
    ),
    CONSTRAINT chk_properties_area CHECK (area_sqft > 0),
    CONSTRAINT chk_properties_price CHECK (asking_price IS NULL OR asking_price >= 0),
    CONSTRAINT chk_properties_status CHECK (status IN ('available', 'booked', 'sold'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_status_histories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(16) NULL,
    to_status VARCHAR(16) NOT NULL,
    changed_by_user_id BIGINT UNSIGNED NULL,
    reason VARCHAR(255) NULL,
    changed_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY ix_property_history_timeline (property_id, changed_at, id),
    KEY ix_property_history_actor (changed_by_user_id),
    CONSTRAINT fk_property_history_property FOREIGN KEY (property_id)
        REFERENCES properties (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_property_history_actor FOREIGN KEY (changed_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT chk_property_history_transition CHECK (
        (from_status IS NULL AND to_status = 'available')
        OR (from_status IS NOT NULL AND (
            (from_status = 'available' AND to_status = 'booked')
            OR (from_status = 'booked' AND to_status IN ('available', 'sold'))
        ))
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

CREATE TRIGGER properties_record_initial_status
AFTER INSERT ON properties
FOR EACH ROW
BEGIN
    IF NEW.status <> 'available' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'New property stock must start as available';
    END IF;

    INSERT INTO property_status_histories
        (property_id, from_status, to_status, changed_by_user_id, reason)
    VALUES
        (NEW.id, NULL, NEW.status, NEW.status_changed_by_user_id, NEW.status_change_reason);
END$$

CREATE TRIGGER properties_record_status_change
AFTER UPDATE ON properties
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        IF NOT (
            (OLD.status = 'available' AND NEW.status = 'booked')
            OR (OLD.status = 'booked' AND NEW.status IN ('available', 'sold'))
        ) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid property status transition';
        END IF;

        INSERT INTO property_status_histories
            (property_id, from_status, to_status, changed_by_user_id, reason)
        VALUES
            (NEW.id, OLD.status, NEW.status, NEW.status_changed_by_user_id, NEW.status_change_reason);
    END IF;
END$$

DELIMITER ;

-- Part 3 booking contract:
-- Start a Laravel DB::transaction. Lock the property row by ID with SELECT ... FOR UPDATE
-- before checking availability or changing any related booking or sale rows.
-- Set status, status_changed_by_user_id and status_change_reason in the same UPDATE.
-- For a standalone reservation, guard the UPDATE with WHERE id = ? AND status = 'available'
-- and treat zero affected rows as unavailable. The audit insert commits or rolls back
-- with the property change. Do not insert the same audit event again in Laravel.

-- ============================================================================
-- BuildSelf Part 2: customer profiles, role-based access and activity logs.
-- Run from this marker onward if Part 1 has already been imported.
-- Requires the existing Breeze users table and Part 1 projects table.
-- ============================================================================

CREATE TABLE IF NOT EXISTS member_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    member_code VARCHAR(32) NOT NULL,
    full_name VARCHAR(160) NOT NULL,
    contact_email VARCHAR(254) NULL,
    phone VARCHAR(32) NULL,
    address VARCHAR(255) NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_member_code (member_code),
    UNIQUE KEY uq_customer_user (user_id),
    KEY ix_customer_status_name (status, full_name),
    KEY ix_customer_email (contact_email),
    KEY ix_customer_phone (phone),
    CONSTRAINT fk_customer_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT chk_customer_status CHECK (status IN ('active', 'inactive'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(64) NOT NULL,
    name VARCHAR(100) NOT NULL,
    scope VARCHAR(12) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code),
    UNIQUE KEY uq_roles_id_scope (id, scope),
    CONSTRAINT chk_roles_scope CHECK (scope IN ('global', 'project'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(100) NOT NULL,
    name VARCHAR(160) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_permissions_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    KEY ix_role_permissions_permission (permission_id, role_id),
    CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id)
        REFERENCES roles (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id)
        REFERENCES permissions (id) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_global_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    role_scope VARCHAR(12) NOT NULL DEFAULT 'global',
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, role_id),
    KEY ix_user_global_roles_scope (role_id, role_scope),
    CONSTRAINT chk_user_global_roles_scope CHECK (role_scope = 'global'),
    CONSTRAINT fk_user_global_roles_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_user_global_roles_role FOREIGN KEY (role_id, role_scope)
        REFERENCES roles (id, scope) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_project_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    role_scope VARCHAR(12) NOT NULL DEFAULT 'project',
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, project_id, role_id),
    KEY ix_user_project_roles_project_user (project_id, user_id),
    KEY ix_user_project_roles_scope (role_id, role_scope),
    CONSTRAINT chk_user_project_roles_scope CHECK (role_scope = 'project'),
    CONSTRAINT fk_user_project_roles_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE ON UPDATE RESTRICT,
    CONSTRAINT fk_user_project_roles_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_user_project_roles_role FOREIGN KEY (role_id, role_scope)
        REFERENCES roles (id, scope) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_user_id BIGINT UNSIGNED NULL,
    project_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    subject_type VARCHAR(64) NOT NULL,
    subject_id BIGINT UNSIGNED NULL,
    metadata JSON NULL,
    occurred_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    KEY ix_activity_project_time (project_id, occurred_at, id),
    KEY ix_activity_actor_time (actor_user_id, occurred_at, id),
    KEY ix_activity_subject_time (subject_type, subject_id, occurred_at, id),
    KEY ix_activity_time (occurred_at, id),
    CONSTRAINT fk_activity_actor FOREIGN KEY (actor_user_id)
        REFERENCES users (id) ON DELETE SET NULL ON UPDATE RESTRICT,
    CONSTRAINT fk_activity_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO roles (code, name, scope) VALUES
    ('administrator', 'Administrator', 'global'),
    ('project_manager', 'Project Manager', 'project');

INSERT INTO permissions (code, name) VALUES
    ('admin.access', 'Open the admin panel'),
    ('projects.view', 'View projects'),
    ('projects.manage', 'Manage projects'),
    ('inventory.view', 'View property inventory'),
    ('inventory.manage', 'Manage property inventory'),
    ('bookings.view', 'View property bookings'),
    ('bookings.manage', 'Confirm and cancel property bookings'),
    ('sales.view', 'View sale agreements'),
    ('sales.manage', 'Create sale agreements'),
    ('installments.view', 'View installment schedules'),
    ('installments.manage', 'Manage unpaid installment schedules'),
    ('payments.view', 'View payments and receipts'),
    ('payments.manage', 'Record payments'),
    ('payments.reverse', 'Reverse payments'),
    ('ledger.view', 'View member agreement ledgers'),
    ('ledger.export', 'Export member ledgers'),
    ('members.view', 'View members'),
    ('members.manage', 'Manage members'),
    ('access.manage', 'Manage roles and permissions'),
    ('activity.view', 'View activity logs');

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
CROSS JOIN permissions
WHERE roles.code = 'administrator'
   OR (roles.code = 'project_manager' AND permissions.code IN (
       'admin.access', 'projects.view', 'inventory.view', 'inventory.manage'
   ));

COMMIT;

-- Application contract for Part 2:
-- Use the existing Breeze user ID. Signup grants no admin roles.
-- Link customer profiles through an authorized action, without matching on email alone.
-- Resolve project permissions only for the requested project. A project-level admin.access
-- permission opens the admin shell and does not grant global or cross-project access.
-- Require global permissions for unscoped customer and role-management operations.
-- Write each profile link, role assignment/revocation and its activity log in one DB::transaction.
-- Treat activity logs as append-only in Laravel. Keep passwords and tokens out of metadata.


-- ============================================================================
-- BuildSelf Part 3: property inquiries, bookings, cancellations and sales.
-- Run from this marker onward when Parts 1 and 2 are already installed.
-- ============================================================================

-- Composite references keep every inquiry, booking and sale within one project.
ALTER TABLE properties ADD UNIQUE KEY uq_properties_project_id (project_id, id);

CREATE TABLE property_inquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    property_id BIGINT UNSIGNED NULL,
    customer_profile_id BIGINT UNSIGNED NULL,
    assigned_to_user_id BIGINT UNSIGNED NULL,
    contact_name VARCHAR(160) NOT NULL,
    contact_email VARCHAR(254) NULL,
    contact_phone VARCHAR(32) NULL,
    message TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inquiries_project_id (project_id, id),
    KEY ix_inquiries_project_status_date (project_id, status, created_at),
    KEY ix_inquiries_project_property (project_id, property_id),
    KEY ix_inquiries_customer_date (customer_profile_id, created_at),
    KEY ix_inquiries_assignee_status (assigned_to_user_id, status),
    CONSTRAINT fk_inquiries_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inquiries_project_property FOREIGN KEY (project_id, property_id)
        REFERENCES properties (project_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_inquiries_customer FOREIGN KEY (customer_profile_id)
        REFERENCES member_profiles (id) ON DELETE RESTRICT,
    CONSTRAINT fk_inquiries_assignee FOREIGN KEY (assigned_to_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_inquiries_contact CHECK (
        customer_profile_id IS NOT NULL OR NULLIF(TRIM(contact_email), '') IS NOT NULL
        OR NULLIF(TRIM(contact_phone), '') IS NOT NULL
    ),
    CONSTRAINT chk_inquiries_status CHECK (status IN ('new', 'in_progress', 'converted', 'closed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_number VARCHAR(40) NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    property_id BIGINT UNSIGNED NOT NULL,
    customer_profile_id BIGINT UNSIGNED NOT NULL,
    inquiry_id BIGINT UNSIGNED NULL,
    agreed_price DECIMAL(16,2) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'confirmed',
    booked_by_user_id BIGINT UNSIGNED NULL,
    booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_by_user_id BIGINT UNSIGNED NULL,
    cancelled_at TIMESTAMP NULL DEFAULT NULL,
    cancellation_reason VARCHAR(255) NULL,
    active_property_id BIGINT UNSIGNED AS (
        CASE WHEN status = 'confirmed' THEN property_id ELSE NULL END
    ) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bookings_number (booking_number),
    UNIQUE KEY uq_bookings_active_property (active_property_id),
    UNIQUE KEY uq_bookings_sale_reference (id, project_id, property_id, customer_profile_id),
    KEY ix_bookings_project_status_date (project_id, status, booked_at),
    KEY ix_bookings_project_property (project_id, property_id),
    KEY ix_bookings_project_inquiry (project_id, inquiry_id),
    KEY ix_bookings_customer_date (customer_profile_id, booked_at),
    KEY ix_bookings_actor (booked_by_user_id),
    KEY ix_bookings_cancel_actor (cancelled_by_user_id),
    CONSTRAINT fk_bookings_property FOREIGN KEY (project_id, property_id)
        REFERENCES properties (project_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_inquiry FOREIGN KEY (project_id, inquiry_id)
        REFERENCES property_inquiries (project_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_profile_id)
        REFERENCES member_profiles (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_actor FOREIGN KEY (booked_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_cancel_actor FOREIGN KEY (cancelled_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_bookings_price CHECK (agreed_price >= 0),
    CONSTRAINT chk_bookings_status CHECK (status IN ('confirmed', 'cancelled', 'sold')),
    CONSTRAINT chk_bookings_cancellation CHECK (
        (status = 'cancelled' AND cancelled_at IS NOT NULL
         AND NULLIF(TRIM(cancellation_reason), '') IS NOT NULL)
        OR (status <> 'cancelled' AND cancelled_at IS NULL AND cancellation_reason IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS property_sales (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sale_number VARCHAR(40) NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    property_id BIGINT UNSIGNED NOT NULL,
    customer_profile_id BIGINT UNSIGNED NOT NULL,
    sale_price DECIMAL(16,2) NOT NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    sold_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sales_number (sale_number),
    UNIQUE KEY uq_sales_property (property_id),
    UNIQUE KEY uq_sales_booking (booking_id),
    KEY ix_sales_booking_reference (booking_id, project_id, property_id, customer_profile_id),
    KEY ix_sales_project_date (project_id, sold_at),
    KEY ix_sales_customer_date (customer_profile_id, sold_at),
    KEY ix_sales_actor (recorded_by_user_id),
    CONSTRAINT fk_sales_booking_reference FOREIGN KEY (booking_id, project_id, property_id, customer_profile_id)
        REFERENCES property_bookings (id, project_id, property_id, customer_profile_id) ON DELETE RESTRICT,
    CONSTRAINT fk_sales_actor FOREIGN KEY (recorded_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_sales_price CHECK (sale_price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- These procedures own their transactions. Call each as a standalone command,
-- outside Laravel DB::transaction. The Laravel PropertyBooking service also supports
-- booking writes with the same property-first lock order and atomic history/audit.
-- Use one write entry point per operation. Sale writes continue to use the sale procedure.
-- Laravel authorizes the actor for the project before CALL. No roles are granted here.
DELIMITER $$

CREATE PROCEDURE confirm_property_booking(
    IN p_booking_number VARCHAR(40), IN p_project_id BIGINT UNSIGNED,
    IN p_property_id BIGINT UNSIGNED, IN p_customer_id BIGINT UNSIGNED,
    IN p_inquiry_id BIGINT UNSIGNED, IN p_price DECIMAL(16,2), IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE booking_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    UPDATE properties
    SET status = 'booked', status_changed_by_user_id = p_actor_id,
        status_change_reason = 'Booking confirmed', updated_at = CURRENT_TIMESTAMP
    WHERE id = p_property_id AND project_id = p_project_id AND status = 'available';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Property is not available in this project';
    END IF;

    IF p_inquiry_id IS NOT NULL THEN
        UPDATE property_inquiries
        SET status = 'converted', customer_profile_id = p_customer_id
        WHERE id = p_inquiry_id AND project_id = p_project_id
          AND (property_id IS NULL OR property_id = p_property_id)
          AND (customer_profile_id IS NULL OR customer_profile_id = p_customer_id)
          AND status IN ('new', 'in_progress');

        IF ROW_COUNT() <> 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inquiry cannot be converted for this booking';
        END IF;
    END IF;

    INSERT INTO property_bookings
        (booking_number, project_id, property_id, customer_profile_id, inquiry_id, agreed_price, booked_by_user_id)
    VALUES (p_booking_number, p_project_id, p_property_id, p_customer_id, p_inquiry_id, p_price, p_actor_id);
    SET booking_id = LAST_INSERT_ID();

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, p_project_id, 'booking.confirmed', 'property_booking', booking_id);
    COMMIT;
    SELECT booking_id AS id;
END$$

CREATE PROCEDURE cancel_property_booking(
    IN p_booking_id BIGINT UNSIGNED, IN p_project_id BIGINT UNSIGNED,
    IN p_reason VARCHAR(255), IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    UPDATE properties
    SET status = 'available', status_changed_by_user_id = p_actor_id,
        status_change_reason = 'Booking cancelled', updated_at = CURRENT_TIMESTAMP
    WHERE id = (SELECT property_id FROM property_bookings WHERE id = p_booking_id AND project_id = p_project_id)
      AND project_id = p_project_id AND status = 'booked';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking property is not reserved';
    END IF;

    UPDATE property_bookings
    SET status = 'cancelled', cancellation_reason = p_reason,
        cancelled_by_user_id = p_actor_id, cancelled_at = CURRENT_TIMESTAMP
    WHERE id = p_booking_id AND project_id = p_project_id AND status = 'confirmed';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only a confirmed booking can be cancelled';
    END IF;

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, p_project_id, 'booking.cancelled', 'property_booking', p_booking_id);
    COMMIT;
END$$

CREATE PROCEDURE record_property_sale(
    IN p_sale_number VARCHAR(40), IN p_booking_id BIGINT UNSIGNED,
    IN p_project_id BIGINT UNSIGNED, IN p_price DECIMAL(16,2), IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE sale_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    UPDATE properties
    SET status = 'sold', status_changed_by_user_id = p_actor_id,
        status_change_reason = 'Sale recorded', updated_at = CURRENT_TIMESTAMP
    WHERE id = (SELECT property_id FROM property_bookings WHERE id = p_booking_id AND project_id = p_project_id)
      AND project_id = p_project_id AND status = 'booked';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale requires a reserved property';
    END IF;

    UPDATE property_bookings SET status = 'sold'
    WHERE id = p_booking_id AND project_id = p_project_id AND status = 'confirmed';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale requires a confirmed booking';
    END IF;

    INSERT INTO property_sales
        (sale_number, booking_id, project_id, property_id, customer_profile_id, sale_price, recorded_by_user_id)
    SELECT p_sale_number, id, project_id, property_id, customer_profile_id, p_price, p_actor_id
    FROM property_bookings WHERE id = p_booking_id;
    SET sale_id = LAST_INSERT_ID();

    INSERT INTO unit_allotments
        (sale_id, allotment_number, allotted_on, recorded_by_user_id, created_at, updated_at)
    SELECT s.id, CONCAT('ALT-', REPLACE(UUID(), '-', '')),
        DATE(UTC_TIMESTAMP() + INTERVAL 6 HOUR), p_actor_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
    FROM property_sales s JOIN properties p ON p.id = s.property_id
    WHERE s.id = sale_id AND p.type = 'flat';

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, p_project_id, 'sale.recorded', 'property_sale', sale_id);
    COMMIT;
    SELECT sale_id AS id;
END$$

DELIMITER ;


-- ============================================================================
-- BuildSelf Part 4: sale installments, payments, receipts and customer ledger.
-- Run from this marker onward when Parts 1 through 3 are already installed.
-- Amounts are BDT. Payments belong to one completed sale and are allocated FIFO.
-- Keep the session timezone consistent with Laravel when deriving business dates.
-- ============================================================================

CREATE TABLE IF NOT EXISTS sale_installments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sale_id BIGINT UNSIGNED NOT NULL,
    installment_number SMALLINT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    paid_amount DECIMAL(16,2) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_installments_number (sale_id, installment_number),
    UNIQUE KEY uq_installments_sale_id (sale_id, id),
    KEY ix_installments_sale_due (sale_id, due_date, id),
    KEY ix_installments_due_sale (due_date, sale_id),
    CONSTRAINT fk_installments_sale FOREIGN KEY (sale_id)
        REFERENCES property_sales (id) ON DELETE RESTRICT,
    CONSTRAINT chk_installment_number CHECK (installment_number > 0),
    CONSTRAINT chk_installment_amount CHECK (amount > 0 AND paid_amount BETWEEN 0 AND amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sale_id BIGINT UNSIGNED NOT NULL,
    payment_number VARCHAR(40) NOT NULL,
    request_key CHAR(36) NULL,
    amount DECIMAL(16,2) NOT NULL,
    method VARCHAR(20) NOT NULL,
    external_reference VARCHAR(100) NULL,
    received_on DATE NOT NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_number (payment_number),
    UNIQUE KEY uq_payments_request (request_key),
    UNIQUE KEY uq_payments_sale_id (sale_id, id),
    KEY ix_payments_sale_received (sale_id, received_on, id),
    KEY ix_payments_received_sale (received_on, sale_id),
    KEY ix_payments_external_reference (method, external_reference),
    KEY ix_payments_actor (recorded_by_user_id),
    CONSTRAINT fk_payments_sale FOREIGN KEY (sale_id)
        REFERENCES property_sales (id) ON DELETE RESTRICT,
    CONSTRAINT fk_payments_actor FOREIGN KEY (recorded_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_payments_amount CHECK (amount > 0),
    CONSTRAINT chk_payments_method CHECK (method IN ('cash', 'bank_transfer', 'cheque', 'mobile_banking', 'card'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_payment_allocations (
    payment_id BIGINT UNSIGNED NOT NULL,
    installment_id BIGINT UNSIGNED NOT NULL,
    sale_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(16,2) NOT NULL,
    PRIMARY KEY (payment_id, installment_id),
    KEY ix_allocations_sale_payment (sale_id, payment_id),
    KEY ix_allocations_sale_installment (sale_id, installment_id),
    CONSTRAINT fk_allocations_payment FOREIGN KEY (sale_id, payment_id)
        REFERENCES sale_payments (sale_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_allocations_installment FOREIGN KEY (sale_id, installment_id)
        REFERENCES sale_installments (sale_id, id) ON DELETE RESTRICT,
    CONSTRAINT chk_allocations_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS money_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id BIGINT UNSIGNED NOT NULL,
    receipt_number VARCHAR(40) NOT NULL,
    issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_receipts_number (receipt_number),
    UNIQUE KEY uq_receipts_payment (payment_id),
    CONSTRAINT fk_receipts_payment FOREIGN KEY (payment_id)
        REFERENCES sale_payments (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_payment_reversals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NOT NULL,
    reversed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reversed_by_user_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_reversals_payment (payment_id),
    KEY ix_payment_reversals_date (reversed_at, payment_id),
    KEY ix_payment_reversals_actor (reversed_by_user_id),
    CONSTRAINT fk_reversals_payment FOREIGN KEY (payment_id)
        REFERENCES sale_payments (id) ON DELETE RESTRICT,
    CONSTRAINT fk_reversals_actor FOREIGN KEY (reversed_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_reversals_reason CHECK (CHAR_LENGTH(TRIM(reason)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE VIEW sale_installment_balances AS
SELECT i.id, i.sale_id, s.project_id, s.customer_profile_id,
       i.installment_number, i.due_date, i.amount, i.paid_amount,
       i.amount - i.paid_amount AS outstanding_amount,
       CASE
           WHEN i.paid_amount = i.amount THEN 'paid'
           WHEN i.due_date < CURRENT_DATE THEN 'overdue'
           WHEN i.paid_amount > 0 THEN 'partial'
           ELSE 'pending'
       END AS status
FROM sale_installments AS i
JOIN property_sales AS s ON s.id = i.sale_id;

-- Receivable subledger. Use SUM(debit - credit) by sale for the contract balance.
-- Use sale_installment_balances to distinguish past-due and upcoming installments.
CREATE VIEW customer_sale_ledger AS
SELECT s.id AS sale_id, s.project_id, s.customer_profile_id,
       'sale' AS entry_type, s.id AS entry_id, s.sale_number AS reference_number,
       DATE(s.sold_at) AS entry_date, s.sale_price AS debit, CAST(0 AS DECIMAL(16,2)) AS credit
FROM property_sales AS s
UNION ALL
SELECT s.id, s.project_id, s.customer_profile_id,
       'payment', p.id, p.payment_number, p.received_on, 0, p.amount
FROM sale_payments AS p
JOIN property_sales AS s ON s.id = p.sale_id
UNION ALL
SELECT s.id, s.project_id, s.customer_profile_id,
       'payment_reversal', r.id, p.payment_number, DATE(r.reversed_at), p.amount, 0
FROM sale_payment_reversals AS r
JOIN sale_payments AS p ON p.id = r.payment_id
JOIN property_sales AS s ON s.id = p.sale_id;

-- Use this view in admin print/list queries to mark reversed receipts.
CREATE VIEW sale_receipt_register AS
SELECT r.id, r.receipt_number, r.issued_at, p.id AS payment_id, p.payment_number,
       p.sale_id, s.project_id, s.customer_profile_id, p.amount, p.method, p.received_on,
       CASE WHEN x.id IS NULL THEN 'issued' ELSE 'void' END AS status
FROM money_receipts AS r
JOIN sale_payments AS p ON p.id = r.payment_id
JOIN property_sales AS s ON s.id = p.sale_id
LEFT JOIN sale_payment_reversals AS x ON x.payment_id = p.id;

-- These procedures own their transactions. Call them outside DB::transaction.
-- Authorize the sale and project in Laravel before calling each procedure.
-- Serialize all payment, reversal and schedule writes for a sale using its row lock.
DELIMITER $$

CREATE PROCEDURE add_sale_installment(
    IN p_sale_id BIGINT UNSIGNED, IN p_number SMALLINT UNSIGNED,
    IN p_due_date DATE, IN p_amount DECIMAL(16,2), IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE contract_price DECIMAL(16,2) DEFAULT NULL;
    DECLARE project BIGINT UNSIGNED;
    DECLARE scheduled DECIMAL(18,2);
    DECLARE installment_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    SELECT sale_price, project_id INTO contract_price, project
    FROM property_sales WHERE id = p_sale_id FOR UPDATE;

    IF contract_price IS NULL OR p_amount IS NULL OR p_amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale and positive installment amount are required';
    END IF;

    SELECT COALESCE(SUM(amount), 0) INTO scheduled FROM sale_installments WHERE sale_id = p_sale_id;
    IF scheduled + p_amount > contract_price THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Installment schedule exceeds the sale price';
    END IF;

    INSERT INTO sale_installments (sale_id, installment_number, due_date, amount)
    VALUES (p_sale_id, p_number, p_due_date, p_amount);
    SET installment_id = LAST_INSERT_ID();
    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, project, 'installment.created', 'sale_installment', installment_id);
    COMMIT;
    SELECT installment_id AS id;
END$$

CREATE PROCEDURE post_sale_payment(
    IN p_sale_id BIGINT UNSIGNED, IN p_payment_number VARCHAR(40), IN p_receipt_number VARCHAR(40),
    IN p_amount DECIMAL(16,2), IN p_method VARCHAR(20), IN p_external_reference VARCHAR(100),
    IN p_received_on DATE, IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE project BIGINT UNSIGNED DEFAULT NULL;
    DECLARE new_payment_id BIGINT UNSIGNED;
    DECLARE installment BIGINT UNSIGNED;
    DECLARE outstanding DECIMAL(18,2);
    DECLARE remaining_amount DECIMAL(16,2);
    DECLARE allocated_amount DECIMAL(16,2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    SELECT project_id INTO project FROM property_sales WHERE id = p_sale_id FOR UPDATE;
    IF project IS NULL OR p_amount IS NULL OR p_amount <= 0 OR p_received_on IS NULL
       OR p_received_on > CURRENT_DATE THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale, positive payment and valid received date are required';
    END IF;

    SELECT COALESCE(SUM(amount - paid_amount), 0) INTO outstanding
    FROM sale_installments WHERE sale_id = p_sale_id;
    IF p_amount > outstanding THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment exceeds scheduled outstanding balance';
    END IF;

    INSERT INTO sale_payments (sale_id, payment_number, amount, method, external_reference, received_on, recorded_by_user_id)
    VALUES (p_sale_id, p_payment_number, p_amount, p_method, p_external_reference, p_received_on, p_actor_id);
    SET new_payment_id = LAST_INSERT_ID();
    SET remaining_amount = p_amount;

    WHILE remaining_amount > 0 DO
        SET installment = NULL;
        SELECT i.id, i.amount - i.paid_amount INTO installment, outstanding
        FROM sale_installments AS i
        WHERE i.sale_id = p_sale_id AND i.paid_amount < i.amount
        ORDER BY i.due_date, i.id LIMIT 1 FOR UPDATE;

        IF installment IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unable to allocate the full payment';
        END IF;

        SET allocated_amount = LEAST(remaining_amount, outstanding);
        UPDATE sale_installments SET paid_amount = paid_amount + allocated_amount WHERE id = installment;
        INSERT INTO sale_payment_allocations (payment_id, installment_id, sale_id, amount)
        VALUES (new_payment_id, installment, p_sale_id, allocated_amount);
        SET remaining_amount = remaining_amount - allocated_amount;
    END WHILE;

    INSERT INTO money_receipts (payment_id, receipt_number) VALUES (new_payment_id, p_receipt_number);
    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, project, 'payment.posted', 'sale_payment', new_payment_id);
    COMMIT;
    SELECT new_payment_id AS id;
END$$

CREATE PROCEDURE reverse_sale_payment(
    IN p_sale_id BIGINT UNSIGNED, IN p_payment_id BIGINT UNSIGNED,
    IN p_reason VARCHAR(255), IN p_actor_id BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE project BIGINT UNSIGNED DEFAULT NULL;
    DECLARE expected_allocations BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    SELECT project_id INTO project FROM property_sales WHERE id = p_sale_id FOR UPDATE;

    IF project IS NULL OR NOT EXISTS (
        SELECT 1 FROM sale_payments WHERE id = p_payment_id AND sale_id = p_sale_id
    ) OR p_reason IS NULL OR TRIM(p_reason) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment must belong to the sale and have a reversal reason';
    END IF;

    INSERT INTO sale_payment_reversals (payment_id, reason, reversed_by_user_id)
    VALUES (p_payment_id, p_reason, p_actor_id);

    SELECT COUNT(*) INTO expected_allocations FROM sale_payment_allocations
    WHERE payment_id = p_payment_id AND sale_id = p_sale_id;

    UPDATE sale_installments AS i
    JOIN sale_payment_allocations AS a ON a.installment_id = i.id AND a.sale_id = i.sale_id
    SET i.paid_amount = i.paid_amount - a.amount
    WHERE a.payment_id = p_payment_id AND a.sale_id = p_sale_id AND i.paid_amount >= a.amount;

    IF expected_allocations = 0 OR ROW_COUNT() <> expected_allocations THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment allocations do not match installment balances';
    END IF;

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor_id, project, 'payment.reversed', 'sale_payment', p_payment_id);
    COMMIT;
END$$

DELIMITER ;

-- Keep payment and allocation rows for traceability. Reversal voids the receipt in
-- sale_receipt_register and adds a balancing ledger entry. It does not issue a refund.
-- A fully scheduled sale has SUM(sale_installments.amount) equal to property_sales.sale_price.
-- The Laravel PaymentLedger service also implements these writes atomically using
-- sale-first row locking, exact minor-unit arithmetic and idempotent request keys.
-- Use one write entry point per operation. Payment history remains append-only.


-- ============================================================================
-- BuildSelf Part 5: material inventory, requisitions, approval and issue.
-- Run from this marker onward when Parts 1 through 4 are already installed.
-- One stock balance per project and material. All quantities use the base unit.
-- ============================================================================

CREATE TABLE materials (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    name VARCHAR(160) NOT NULL,
    unit_code VARCHAR(20) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_materials_code (code),
    KEY ix_materials_active_name (is_active, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_material_stocks (
    project_id BIGINT UNSIGNED NOT NULL,
    material_id BIGINT UNSIGNED NOT NULL,
    on_hand_qty DECIMAL(16,3) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, material_id),
    KEY ix_project_material_stocks_material (material_id, project_id),
    CONSTRAINT fk_material_stocks_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_material_stocks_material FOREIGN KEY (material_id)
        REFERENCES materials (id) ON DELETE RESTRICT,
    CONSTRAINT chk_material_stock_qty CHECK (on_hand_qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE material_requisitions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    requisition_number VARCHAR(40) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'draft',
    needed_on DATE NULL,
    notes VARCHAR(500) NULL,
    requested_by_user_id BIGINT UNSIGNED NULL,
    submitted_at TIMESTAMP NULL DEFAULT NULL,
    decided_by_user_id BIGINT UNSIGNED NULL,
    decided_at TIMESTAMP NULL DEFAULT NULL,
    decision_note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requisitions_project_number (project_id, requisition_number),
    UNIQUE KEY uq_requisitions_project_id (project_id, id),
    KEY ix_requisitions_project_status_date (project_id, status, created_at),
    KEY ix_requisitions_requester (requested_by_user_id, created_at),
    KEY ix_requisitions_decider (decided_by_user_id),
    CONSTRAINT fk_requisitions_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_requisitions_requester FOREIGN KEY (requested_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_requisitions_decider FOREIGN KEY (decided_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_requisition_status CHECK (status IN (
        'draft', 'submitted', 'approved', 'rejected', 'partially_issued', 'issued'
    ))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE material_requisition_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    requisition_id BIGINT UNSIGNED NOT NULL,
    material_id BIGINT UNSIGNED NOT NULL,
    requested_qty DECIMAL(16,3) NOT NULL,
    issued_qty DECIMAL(16,3) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requisition_items_material (requisition_id, material_id),
    UNIQUE KEY uq_requisition_items_stock_reference (project_id, material_id, id),
    KEY ix_requisition_items_project_header (project_id, requisition_id),
    KEY ix_requisition_items_material (material_id),
    CONSTRAINT fk_requisition_items_header FOREIGN KEY (project_id, requisition_id)
        REFERENCES material_requisitions (project_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_requisition_items_material FOREIGN KEY (material_id)
        REFERENCES materials (id) ON DELETE RESTRICT,
    CONSTRAINT chk_requisition_item_qty CHECK (
        requested_qty > 0 AND issued_qty BETWEEN 0 AND requested_qty
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE material_stock_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    material_id BIGINT UNSIGNED NOT NULL,
    requisition_item_id BIGINT UNSIGNED NULL,
    movement_number VARCHAR(48) NOT NULL,
    type VARCHAR(12) NOT NULL,
    quantity DECIMAL(16,3) NOT NULL,
    note VARCHAR(255) NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    recorded_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (id),
    UNIQUE KEY uq_material_movements_number (project_id, movement_number),
    KEY ix_material_movements_stock_date (project_id, material_id, recorded_at, id),
    KEY ix_material_movements_project_date (project_id, recorded_at, id),
    KEY ix_material_movements_item (project_id, material_id, requisition_item_id),
    KEY ix_material_movements_actor (recorded_by_user_id),
    CONSTRAINT fk_material_movements_stock FOREIGN KEY (project_id, material_id)
        REFERENCES project_material_stocks (project_id, material_id) ON DELETE RESTRICT,
    CONSTRAINT fk_material_movements_item FOREIGN KEY (project_id, material_id, requisition_item_id)
        REFERENCES material_requisition_items (project_id, material_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_material_movements_actor FOREIGN KEY (recorded_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_material_movement_qty CHECK (quantity > 0),
    CONSTRAINT chk_material_movement_type CHECK (
        (type = 'receipt' AND requisition_item_id IS NULL)
        OR (type = 'issue' AND requisition_item_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE VIEW material_requisition_item_balances AS
SELECT i.id, i.project_id, i.requisition_id, r.requisition_number, r.status,
       i.material_id, m.unit_code, i.requested_qty, i.issued_qty,
       CASE WHEN r.status IN ('approved', 'partially_issued', 'issued')
           THEN i.requested_qty - i.issued_qty ELSE 0 END AS remaining_to_issue,
       COALESCE(s.on_hand_qty, 0) AS on_hand_qty
FROM material_requisition_items AS i
JOIN material_requisitions AS r ON r.id = i.requisition_id
JOIN materials AS m ON m.id = i.material_id
LEFT JOIN project_material_stocks AS s
    ON s.project_id = i.project_id AND s.material_id = i.material_id;

START TRANSACTION;
INSERT INTO permissions (code, name) VALUES
    ('materials.view', 'View project material inventory and requisitions'),
    ('materials.requisition', 'Create and submit project material requisitions'),
    ('materials.approve', 'Approve or reject material requisitions'),
    ('materials.stock', 'Record material receipts and issues');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles AS r CROSS JOIN permissions AS p
WHERE p.code IN ('materials.view', 'materials.requisition', 'materials.approve', 'materials.stock')
  AND (r.code = 'administrator'
       OR (r.code = 'project_manager' AND p.code IN ('materials.view', 'materials.requisition')));
COMMIT;

-- Procedures own their transactions and are called outside DB::transaction.
-- Laravel checks project permissions before CALL. For draft item writes, lock the
-- requisition header with FOR UPDATE and verify status='draft' in the same transaction.
-- Approval covers the whole requisition. Issuing its approved quantities can happen in parts.
DELIMITER $$

CREATE PROCEDURE submit_material_requisition(
    IN p_project BIGINT UNSIGNED, IN p_requisition BIGINT UNSIGNED, IN p_actor BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE current_status VARCHAR(24) DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    SELECT status INTO current_status FROM material_requisitions
    WHERE id = p_requisition AND project_id = p_project FOR UPDATE;

    IF current_status IS NULL OR current_status <> 'draft'
       OR NOT EXISTS (SELECT 1 FROM material_requisition_items WHERE requisition_id = p_requisition) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A draft requisition with items is required';
    END IF;

    UPDATE material_requisitions SET status = 'submitted', submitted_at = CURRENT_TIMESTAMP
    WHERE id = p_requisition;
    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor, p_project, 'requisition.submitted', 'material_requisition', p_requisition);
    COMMIT;
END$$

CREATE PROCEDURE decide_material_requisition(
    IN p_project BIGINT UNSIGNED, IN p_requisition BIGINT UNSIGNED,
    IN p_decision VARCHAR(24), IN p_note VARCHAR(255), IN p_actor BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    IF p_decision IS NULL OR p_decision NOT IN ('approved', 'rejected')
       OR (p_decision = 'rejected' AND NULLIF(TRIM(p_note), '') IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Valid decision required, with a reason for rejection';
    END IF;

    UPDATE material_requisitions
    SET status = p_decision, decision_note = p_note, decided_at = CURRENT_TIMESTAMP,
        decided_by_user_id = p_actor
    WHERE id = p_requisition AND project_id = p_project AND status = 'submitted';

    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only submitted requisitions can be decided';
    END IF;

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor, p_project, CONCAT('requisition.', p_decision), 'material_requisition', p_requisition);
    COMMIT;
END$$

CREATE PROCEDURE receive_project_material(
    IN p_project BIGINT UNSIGNED, IN p_material BIGINT UNSIGNED,
    IN p_number VARCHAR(48), IN p_qty DECIMAL(16,3), IN p_note VARCHAR(255), IN p_actor BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE movement_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    IF p_qty IS NULL OR p_qty <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Receipt quantity must be positive';
    END IF;

    INSERT INTO project_material_stocks (project_id, material_id, on_hand_qty)
    VALUES (p_project, p_material, p_qty)
    ON DUPLICATE KEY UPDATE on_hand_qty = on_hand_qty + VALUES(on_hand_qty);

    INSERT INTO material_stock_movements
        (project_id, material_id, movement_number, type, quantity, note, recorded_by_user_id)
    VALUES (p_project, p_material, p_number, 'receipt', p_qty, p_note, p_actor);
    SET movement_id = LAST_INSERT_ID();
    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor, p_project, 'material.received', 'material_stock_movement', movement_id);
    COMMIT;
    SELECT movement_id AS id;
END$$

CREATE PROCEDURE issue_requisition_material(
    IN p_project BIGINT UNSIGNED, IN p_requisition BIGINT UNSIGNED, IN p_item BIGINT UNSIGNED,
    IN p_number VARCHAR(48), IN p_qty DECIMAL(16,3), IN p_note VARCHAR(255), IN p_actor BIGINT UNSIGNED
)
SQL SECURITY INVOKER
BEGIN
    DECLARE current_status VARCHAR(24) DEFAULT NULL;
    DECLARE item_material BIGINT UNSIGNED DEFAULT NULL;
    DECLARE movement_id BIGINT UNSIGNED;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

    START TRANSACTION;
    SELECT status INTO current_status FROM material_requisitions
    WHERE id = p_requisition AND project_id = p_project FOR UPDATE;

    IF current_status IS NULL OR current_status NOT IN ('approved', 'partially_issued')
       OR p_qty IS NULL OR p_qty <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Approved requisition and positive issue quantity required';
    END IF;

    SELECT material_id INTO item_material FROM material_requisition_items
    WHERE id = p_item AND project_id = p_project AND requisition_id = p_requisition FOR UPDATE;
    IF item_material IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Item does not belong to this requisition';
    END IF;

    UPDATE material_requisition_items SET issued_qty = issued_qty + p_qty
    WHERE id = p_item AND requested_qty - issued_qty >= p_qty;
    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Quantity exceeds what remains to issue';
    END IF;

    UPDATE project_material_stocks SET on_hand_qty = on_hand_qty - p_qty
    WHERE project_id = p_project AND material_id = item_material AND on_hand_qty >= p_qty;
    IF ROW_COUNT() <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient material stock for this project';
    END IF;

    INSERT INTO material_stock_movements
        (project_id, material_id, requisition_item_id, movement_number, type, quantity, note, recorded_by_user_id)
    VALUES (p_project, item_material, p_item, p_number, 'issue', p_qty, p_note, p_actor);
    SET movement_id = LAST_INSERT_ID();

    UPDATE material_requisitions
    SET status = CASE WHEN EXISTS (
        SELECT 1 FROM material_requisition_items
        WHERE requisition_id = p_requisition AND issued_qty < requested_qty
    ) THEN 'partially_issued' ELSE 'issued' END
    WHERE id = p_requisition;

    INSERT INTO activity_logs (actor_user_id, project_id, action, subject_type, subject_id)
    VALUES (p_actor, p_project, 'material.issued', 'material_stock_movement', movement_id);
    COMMIT;
    SELECT movement_id AS id;
END$$

DELIMITER ;

-- Use the stock procedures for writes. Do not edit on-hand or issued quantities directly.
-- Receipt and issue history are preserved. Supplier purchasing and returns are outside Part 5.


-- ============================================================================
-- BuildSelf Part 6: public website, CMS content, publication and contact inbox.
-- Run from this marker onward when Parts 1 through 5 are already installed.
-- Project-specific inquiries continue to use Part 3 property_inquiries.
-- Store media files in Laravel storage. The database stores disk/path and metadata.
-- ============================================================================

CREATE TABLE website_settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value JSON NOT NULL,
    updated_by_user_id BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key),
    KEY ix_website_settings_actor (updated_by_user_id),
    CONSTRAINT fk_website_settings_actor FOREIGN KEY (updated_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_pages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(160) NOT NULL,
    title VARCHAR(180) NOT NULL,
    meta_title VARCHAR(180) NULL,
    meta_description VARCHAR(255) NULL,
    published_at DATETIME NULL,
    updated_by_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_pages_slug (slug),
    KEY ix_website_pages_published (published_at, id),
    KEY ix_website_pages_actor (updated_by_user_id),
    CONSTRAINT fk_website_pages_actor FOREIGN KEY (updated_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_page_sections (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    page_id BIGINT UNSIGNED NOT NULL,
    section_key VARCHAR(64) NOT NULL,
    layout_type VARCHAR(32) NOT NULL,
    content JSON NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_visible BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_sections_key (page_id, section_key),
    KEY ix_website_sections_display (page_id, is_visible, position, id),
    CONSTRAINT fk_website_sections_page FOREIGN KEY (page_id)
        REFERENCES website_pages (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    disk VARCHAR(32) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    alt_text VARCHAR(255) NULL,
    uploaded_by_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_website_media_file (disk, file_path),
    KEY ix_website_media_uploader (uploaded_by_user_id),
    CONSTRAINT fk_website_media_uploader FOREIGN KEY (uploaded_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_section_media (
    section_id BIGINT UNSIGNED NOT NULL,
    media_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (section_id, media_id),
    KEY ix_website_section_media_display (section_id, position, media_id),
    KEY ix_website_section_media_asset (media_id),
    CONSTRAINT fk_website_section_media_section FOREIGN KEY (section_id)
        REFERENCES website_page_sections (id) ON DELETE CASCADE,
    CONSTRAINT fk_website_section_media_asset FOREIGN KEY (media_id)
        REFERENCES website_media (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_property_listings (
    property_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    slug VARCHAR(160) NOT NULL,
    title VARCHAR(180) NOT NULL,
    summary TEXT NULL,
    cover_media_id BIGINT UNSIGNED NULL,
    show_price BOOLEAN NOT NULL DEFAULT FALSE,
    published_at DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (property_id),
    UNIQUE KEY uq_website_property_listings_slug (project_id, slug),
    KEY ix_website_property_listings_publish (project_id, published_at, property_id),
    KEY ix_website_property_listings_project_property (project_id, property_id),
    KEY ix_website_property_listings_cover (cover_media_id),
    CONSTRAINT fk_website_property_listings_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_website_property_listings_property FOREIGN KEY (project_id, property_id)
        REFERENCES properties (project_id, id) ON DELETE RESTRICT,
    CONSTRAINT fk_website_property_listings_cover FOREIGN KEY (cover_media_id)
        REFERENCES website_media (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_property_media (
    property_id BIGINT UNSIGNED NOT NULL,
    media_id BIGINT UNSIGNED NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (property_id, media_id),
    KEY ix_website_property_media_display (property_id, position, media_id),
    KEY ix_website_property_media_asset (media_id),
    CONSTRAINT fk_website_property_media_listing FOREIGN KEY (property_id)
        REFERENCES website_property_listings (property_id) ON DELETE CASCADE,
    CONSTRAINT fk_website_property_media_asset FOREIGN KEY (media_id)
        REFERENCES website_media (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    contact_name VARCHAR(160) NOT NULL,
    contact_email VARCHAR(254) NULL,
    contact_phone VARCHAR(32) NULL,
    subject VARCHAR(180) NULL,
    message TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'new',
    assigned_to_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_website_contact_status_date (status, created_at, id),
    KEY ix_website_contact_assignee_status (assigned_to_user_id, status, created_at),
    CONSTRAINT fk_website_contact_assignee FOREIGN KEY (assigned_to_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_website_contact_method CHECK (
        NULLIF(TRIM(contact_email), '') IS NOT NULL OR NULLIF(TRIM(contact_phone), '') IS NOT NULL
    ),
    CONSTRAINT chk_website_contact_message CHECK (CHAR_LENGTH(TRIM(message)) > 0),
    CONSTRAINT chk_website_contact_status CHECK (status IN ('new', 'in_progress', 'closed'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public reads use these views. Keep CMS and contact tables behind admin authorization.
-- published_at is a UTC calendar timestamp. NULL means unpublished.
CREATE SQL SECURITY INVOKER VIEW website_public_pages AS
SELECT id, slug, title, meta_title, meta_description, published_at
FROM website_pages
WHERE published_at <= UTC_TIMESTAMP();

CREATE SQL SECURITY INVOKER VIEW website_public_page_sections AS
SELECT s.id, s.page_id, s.section_key, s.layout_type, s.content, s.position
FROM website_page_sections AS s
JOIN website_public_pages AS p ON p.id = s.page_id
WHERE s.is_visible = TRUE;

CREATE SQL SECURITY INVOKER VIEW website_public_projects AS
SELECT p.id, p.slug, p.name, p.address, p.district,
       p.description, cover.id AS cover_image_id, p.featured_rank, p.published_at
FROM projects AS p
JOIN project_images AS cover ON cover.project_id = p.id AND cover.is_cover = TRUE
WHERE p.status IN ('active', 'upcoming', 'completed') AND p.published_at <= UTC_TIMESTAMP();

CREATE SQL SECURITY INVOKER VIEW website_public_properties AS
SELECT p.id, p.project_id, pr.slug AS project_slug, w.slug, w.title, w.summary,
       w.cover_media_id, w.published_at, p.type, p.area_sqft, p.bedrooms, p.bathrooms,
       p.status AS availability, IF(w.show_price, p.asking_price, NULL) AS asking_price
FROM website_property_listings AS w
JOIN properties AS p ON p.id = w.property_id AND p.project_id = w.project_id
JOIN website_public_projects AS pr ON pr.id = p.project_id
WHERE w.published_at <= UTC_TIMESTAMP();

START TRANSACTION;

INSERT INTO permissions (code, name) VALUES
    ('website.content.manage', 'Manage website pages, settings and media'),
    ('website.listings.manage', 'Manage public project and property listings'),
    ('website.contacts.manage', 'Manage website contact messages');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles AS r CROSS JOIN permissions AS p
WHERE r.code = 'administrator'
  AND p.code IN ('website.content.manage', 'website.listings.manage', 'website.contacts.manage');

INSERT INTO website_settings (setting_key, setting_value)
VALUES ('site.name', JSON_QUOTE('BuildSelf'));

INSERT INTO website_pages (slug, title, meta_title)
VALUES ('home', 'Home', 'BuildSelf | Cooperative Real Estate');

COMMIT;

-- Laravel integration:
-- Keep website.home as the existing Blade homepage until CMS content is published.
-- Validate an allowlist of layout types and JSON fields. Render text escaped and use
-- storage-generated media URLs. Do not render arbitrary HTML from section content.
-- Save a content edit, its media links and the activity log in the same DB::transaction.
-- Scope public gallery queries through the corresponding public view before returning media.
-- Contact messages are private. Validate and rate-limit submissions in Laravel.
-- Property availability is read directly from Part 1. Apply availability='available'
-- when displaying available-only inventory, and recheck it before accepting a booking.


-- ============================================================================
-- BuildSelf Part 7: admin dashboard, reports, saved filters and PDF/Excel exports.
-- Run from this marker onward when Parts 1 through 6 are already installed.
-- These are ERP reporting views. They do not contain customer login credentials.
-- ============================================================================

CREATE SQL SECURITY INVOKER VIEW report_project_property_stock AS
SELECT project_id,
       COUNT(*) AS total_properties,
       SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_properties,
       SUM(CASE WHEN status = 'booked' THEN 1 ELSE 0 END) AS booked_properties,
       SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) AS sold_properties
FROM properties
GROUP BY project_id;

CREATE SQL SECURITY INVOKER VIEW report_project_sales_totals AS
SELECT project_id, COUNT(*) AS total_sales, SUM(sale_price) AS total_sale_value
FROM property_sales
GROUP BY project_id;

CREATE SQL SECURITY INVOKER VIEW report_daily_collection_entries AS
SELECT s.project_id, s.customer_profile_id, p.received_on AS report_date,
       p.amount AS gross_amount, CAST(0 AS DECIMAL(16,2)) AS reversed_amount
FROM sale_payments AS p
JOIN property_sales AS s ON s.id = p.sale_id
UNION ALL
SELECT s.project_id, s.customer_profile_id, DATE(r.reversed_at),
       CAST(0 AS DECIMAL(16,2)), p.amount
FROM sale_payment_reversals AS r
JOIN sale_payments AS p ON p.id = r.payment_id
JOIN property_sales AS s ON s.id = p.sale_id;

-- Receipts are reported on received_on, reversals on the date recorded.
-- Net collection is gross receipts less reversals, which can be negative on a given day.
CREATE SQL SECURITY INVOKER VIEW report_project_daily_collections AS
SELECT project_id, report_date, SUM(gross_amount) AS gross_collections,
       SUM(reversed_amount) AS reversals,
       SUM(gross_amount) - SUM(reversed_amount) AS net_collections
FROM report_daily_collection_entries
GROUP BY project_id, report_date;

CREATE SQL SECURITY INVOKER VIEW report_sale_collection_totals AS
SELECT p.sale_id, SUM(p.amount) AS gross_collections,
       SUM(CASE WHEN r.id IS NOT NULL THEN p.amount ELSE 0 END) AS reversed_collections,
       SUM(CASE WHEN r.id IS NULL THEN p.amount ELSE 0 END) AS net_collections
FROM sale_payments AS p
LEFT JOIN sale_payment_reversals AS r ON r.payment_id = p.id
GROUP BY p.sale_id;

CREATE SQL SECURITY INVOKER VIEW report_sale_installment_totals AS
SELECT sale_id, SUM(amount) AS scheduled_amount,
       SUM(amount - paid_amount) AS scheduled_outstanding,
       SUM(CASE WHEN due_date < CURRENT_DATE THEN amount - paid_amount ELSE 0 END) AS overdue_amount,
       MIN(CASE WHEN amount > paid_amount THEN due_date ELSE NULL END) AS next_unpaid_due_date
FROM sale_installments
GROUP BY sale_id;

-- Contract outstanding covers the entire sale price. Overdue covers scheduled
-- installments whose due date has passed. Report each metric separately.
CREATE SQL SECURITY INVOKER VIEW report_customer_sale_dues AS
SELECT s.id AS sale_id, s.sale_number, s.project_id, s.customer_profile_id, s.sold_at,
       s.sale_price, COALESCE(c.net_collections, 0) AS net_collections,
       s.sale_price - COALESCE(c.net_collections, 0) AS contract_outstanding,
       COALESCE(i.scheduled_amount, 0) AS scheduled_amount,
       s.sale_price - COALESCE(i.scheduled_amount, 0) AS unscheduled_amount,
       COALESCE(i.scheduled_outstanding, 0) AS scheduled_outstanding,
       COALESCE(i.overdue_amount, 0) AS overdue_amount, i.next_unpaid_due_date
FROM property_sales AS s
LEFT JOIN report_sale_collection_totals AS c ON c.sale_id = s.id
LEFT JOIN report_sale_installment_totals AS i ON i.sale_id = s.id;

CREATE SQL SECURITY INVOKER VIEW report_project_finance_totals AS
SELECT project_id, SUM(net_collections) AS net_collections,
       SUM(contract_outstanding) AS contract_outstanding,
       SUM(scheduled_outstanding) AS scheduled_outstanding,
       SUM(overdue_amount) AS overdue_amount
FROM report_customer_sale_dues
GROUP BY project_id;

-- Each aggregate has one row per project, avoiding stock/sale/payment join fan-out.
CREATE SQL SECURITY INVOKER VIEW report_admin_project_overview AS
SELECT p.id AS project_id, p.code AS project_code, p.name AS project_name,
       COALESCE(st.total_properties, 0) AS total_properties,
       COALESCE(st.available_properties, 0) AS available_properties,
       COALESCE(st.booked_properties, 0) AS booked_properties,
       COALESCE(st.sold_properties, 0) AS sold_properties,
       COALESCE(s.total_sales, 0) AS total_sales,
       COALESCE(s.total_sale_value, 0) AS total_sale_value,
       COALESCE(f.net_collections, 0) AS net_collections,
       COALESCE(f.contract_outstanding, 0) AS contract_outstanding,
       COALESCE(f.scheduled_outstanding, 0) AS scheduled_outstanding,
       COALESCE(f.overdue_amount, 0) AS overdue_amount
FROM projects AS p
LEFT JOIN report_project_property_stock AS st ON st.project_id = p.id
LEFT JOIN report_project_sales_totals AS s ON s.project_id = p.id
LEFT JOIN report_project_finance_totals AS f ON f.project_id = p.id;

CREATE TABLE saved_report_filters (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NULL,
    report_key VARCHAR(32) NOT NULL,
    name VARCHAR(100) NOT NULL,
    filters JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_saved_report_filter_name (user_id, report_key, name),
    KEY ix_saved_report_filters_project (project_id, report_key),
    CONSTRAINT fk_saved_report_filters_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_saved_report_filters_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT chk_saved_report_key CHECK (report_key IN (
        'project_overview', 'collections', 'customer_dues', 'customer_ledger', 'receipts'
    )),
    CONSTRAINT chk_saved_report_filters_object CHECK (JSON_TYPE(filters) = 'OBJECT')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_exports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_key CHAR(36) NOT NULL,
    requested_by_user_id BIGINT UNSIGNED NULL,
    project_id BIGINT UNSIGNED NULL,
    report_key VARCHAR(32) NOT NULL,
    format VARCHAR(8) NOT NULL,
    filters JSON NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'queued',
    private_disk VARCHAR(32) NULL,
    file_path VARCHAR(255) NULL,
    error_code VARCHAR(64) NULL,
    created_at TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    started_at TIMESTAMP(6) NULL,
    finished_at TIMESTAMP(6) NULL,
    expires_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_report_exports_request (request_key),
    KEY ix_report_exports_requester (requested_by_user_id, created_at, id),
    KEY ix_report_exports_project (project_id, created_at, id),
    KEY ix_report_exports_queue (status, created_at, id),
    KEY ix_report_exports_expiry (status, expires_at, id),
    CONSTRAINT fk_report_exports_requester FOREIGN KEY (requested_by_user_id)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_report_exports_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT chk_report_exports_key CHECK (report_key IN (
        'project_overview', 'collections', 'customer_dues', 'customer_ledger', 'receipts'
    )),
    CONSTRAINT chk_report_exports_format CHECK (format IN ('pdf', 'xlsx')),
    CONSTRAINT chk_report_exports_filters_object CHECK (JSON_TYPE(filters) = 'OBJECT'),
    CONSTRAINT chk_report_exports_status CHECK (status IN ('queued', 'processing', 'completed', 'failed', 'expired')),
    CONSTRAINT chk_report_exports_file CHECK (
        (status = 'completed' AND private_disk IS NOT NULL AND file_path IS NOT NULL AND expires_at IS NOT NULL)
        OR (status <> 'completed' AND private_disk IS NULL AND file_path IS NULL)
    ),
    CONSTRAINT chk_report_exports_times CHECK (
        (status = 'queued' AND started_at IS NULL AND finished_at IS NULL)
        OR (status = 'processing' AND started_at IS NOT NULL AND finished_at IS NULL)
        OR (status IN ('completed', 'failed', 'expired') AND started_at IS NOT NULL
            AND finished_at IS NOT NULL AND finished_at >= started_at)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
INSERT INTO permissions (code, name) VALUES
    ('reports.operations.view', 'View project operations and stock reports'),
    ('reports.finance.view', 'View collections, dues, ledger and receipt reports'),
    ('reports.export', 'Export authorized reports as PDF or Excel');

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles AS r CROSS JOIN permissions AS p
WHERE p.code IN ('reports.operations.view', 'reports.finance.view', 'reports.export')
  AND (r.code = 'administrator'
       OR (r.code = 'project_manager' AND p.code = 'reports.operations.view'));
COMMIT;

-- Laravel integration:
-- Restrict every dashboard/report query to authorized project IDs. A NULL project
-- on a saved filter or export means system-wide and requires global permission.
-- Require both the report's view permission and reports.export for export requests.
-- Use report keys and validated filter values. Never turn filter JSON into raw SQL.
-- Create the queued export row and its audit event in one DB::transaction, then
-- dispatch the Laravel job after commit. Reuse request_key when the request is retried.
-- Claim via UPDATE ... WHERE id = ? AND status = 'queued', continuing only on one
-- affected row. Use started_at as the claim token for guarded publish/fail updates.
-- Recheck current access before generating and before download. Restrict downloads
-- to the requester with current permission and a nonexpired private file.
-- A timed-out claim may be requeued with a guarded update of status and started_at.
-- Generate to a claim-specific private path and delete orphan files on a failed publish.
-- Reuse customer_sale_ledger and sale_receipt_register from Part 4 for those reports.
-- This section defines data and job tracking. Blade screens and file generation are Laravel work.

-- Land Share Registry and Unit Allotments (Laravel migration 2026_12_14_230000).
-- Run php artisan migrate first. The migration owns these two existing-table columns
-- projects.total_land_shares DECIMAL(14,4) NULL
-- properties.land_share_quantity DECIMAL(14,4) NULL
-- A share is a project-defined quantity, not a square-foot measurement.
-- Per-flat quantities are defaults. Agreement allocations record the issued quantities.
-- Member, property and project are inherited from the immutable sale agreement.
CREATE TABLE IF NOT EXISTS land_share_allocations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(14,4) NOT NULL,
    allocated_on DATE NOT NULL,
    deed_number VARCHAR(100) NULL,
    registered_on DATE NULL,
    registration_office VARCHAR(180) NULL,
    notes TEXT NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY land_share_allocations_sale_id_unique (sale_id),
    KEY land_share_allocations_registered_on_id_index (registered_on, id),
    CONSTRAINT land_share_allocations_sale_id_foreign FOREIGN KEY (sale_id) REFERENCES property_sales(id) ON DELETE RESTRICT,
    CONSTRAINT land_share_allocations_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS unit_allotments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sale_id BIGINT UNSIGNED NOT NULL,
    allotment_number VARCHAR(40) NOT NULL,
    allotted_on DATE NOT NULL,
    notes TEXT NULL,
    recorded_by_user_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY unit_allotments_sale_id_unique (sale_id),
    UNIQUE KEY unit_allotments_allotment_number_unique (allotment_number),
    KEY unit_allotments_allotted_on_id_index (allotted_on, id),
    CONSTRAINT unit_allotments_sale_id_foreign FOREIGN KEY (sale_id) REFERENCES property_sales(id) ON DELETE RESTRICT,
    CONSTRAINT unit_allotments_recorded_by_user_id_foreign FOREIGN KEY (recorded_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;
INSERT IGNORE INTO permissions (code, name) VALUES
    ('ownership.view', 'View land shares and unit allotments'),
    ('ownership.manage', 'Manage land shares and unit allotments');
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE r.code = 'administrator' AND p.code IN ('ownership.view', 'ownership.manage');
COMMIT;
-- Writes use PropertyOwnership inside DB::transaction. Lock project, agreement
-- and property in that order. Project capacity edits also lock the project row.
-- Compare version before updating, then sum issued quantities in the same lock.
-- Work in integer ten-thousandths to prevent fractional-share rounding errors.
-- The unique sale_id in both tables, together with property_sales.property_id
-- being unique, prevents duplicate allotment or duplicate registry records.
-- No new member or property entry is created during ownership allocation.
-- Laravel creates flat allotments in PropertyBooking::convertToSale inside the
-- agreement transaction. Allotment number and date are derived automatically.
-- Migration 2026_12_14_240000 backfills existing flat agreements without altering
-- previously recorded allotments. The registry permits notes updates only.

