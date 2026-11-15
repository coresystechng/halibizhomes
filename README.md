# HALIBIZ Flexible & Smart Home
Providing sustainable, secure, and modern housing solutions. 

## Flexown eligibility rollout

1. Import [the Flexown migration](admin/migrations/001_flexown_eligibility.sql) into the database configured for the PHP admin. On a fresh database, import [the base schema](admin/halibiz_db.sql) first.
2. Sign in to the admin dashboard and open **Flexown Eligibility** to check the queue. Staff alerts use the existing admin mail recipient. Eligibility receipts use the same mail transport and go to the applicant when an email address is provided.
3. Set `HALIBIZ_FLEXOWN_ENABLED=1` in the PHP environment to open the public form. For Apache installations that permit `SetEnv` in the site configuration, use `SetEnv HALIBIZ_FLEXOWN_ENABLED 1`. Removing the variable closes intake and keeps the staff queue available.

The confirmation and staff notification use the same `FX-…` reference. Use it on the physical application form when the customer visits the office.
