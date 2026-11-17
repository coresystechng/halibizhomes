# HALIBIZ Flexible & Smart Home
Providing sustainable, secure, and modern housing solutions. 

## Flexown eligibility rollout

1. Import [the Flexown migration](admin/migrations/001_flexown_eligibility.sql) into the database configured for the PHP admin. On a fresh database, import [the base schema](admin/halibiz_db.sql) first.
2. Sign in to the admin dashboard and open **Flexown Eligibility** to check the queue. Staff alerts use the existing admin mail recipient. Eligibility receipts use the same mail transport and go to the applicant when an email address is provided.
3. Set `HALIBIZ_FLEXOWN_ENABLED=1` in the PHP environment to open the public form. For Apache installations that permit `SetEnv` in the site configuration, use `SetEnv HALIBIZ_FLEXOWN_ENABLED 1`. Removing the variable closes intake and keeps the staff queue available.

The confirmation and staff notification use the same `FX-…` reference. Use it on the physical application form when the customer visits the office.

## Flexown joint ventures rollout

1. Import [the joint ventures migration](admin/migrations/002_flexown_joint_ventures.sql) into the PHP admin database through cPanel’s phpMyAdmin. It copies earlier Flexown joint venture enquiries from Contact Inquiries, and can be run again to pick up any that arrived during deployment.
2. Deploy the updated site files. Sign in and open **Joint Ventures** from the admin navigation. Check the queue, open a record by its `JV-…` reference and use **Print**.
3. Submit a test enquiry through **Get Started** on the Flexown page. Verify that the confirmation, admin record and staff email use the same reference.

Earlier contact detail links for migrated enquiries open the new joint venture record. Original contact rows are retained in the database.
