# BuildSelf module structure

BuildSelf uses nwidart Laravel Modules. Business code belongs to its owning module. Root resources contain shared UI and build entry points.

| Module | Responsibility |
|---|---|
| AccessControl | User model, login, registration, profile, account middleware, roles, permissions and project access assignments |
| Projects | Projects, buildings, floors, properties, availability, inventory history and square-foot pricing |
| Members | Member profiles, public membership applications, administrative review, member credentials and the customer portal |
| Sales | Property inquiries, bookings, cancellations and sale agreements |
| Finance | Installments, payments, reversals, receipts and member ledger calculations |
| Ownership | Land share allocations and unit allotments |
| Materials | Material catalog, project stock, requisitions, approval, stock receipts, issues and movement history |
| Construction | Construction milestones, private site photos, publication, project progress and member access based on bookings or agreements |
| Dashboard | Permission-aware administrative overview |
| Website | Public landing, About and project presentation, public contact form and website interactions |
| DemoData | Sample data seeders and the explicitly invoked database rebuild command |

Each module owns its HTTP controllers and requests, services, routes, views, assets, migrations and feature tests. Module providers register their routes, authorization gates and commands. Composer loads module namespaces through the existing composer merge configuration.

Root app contains the base controller, shared layout components and application bootstrap provider. Root resources contain shared layouts, buttons, fields, tables, dialogs, loaders, navigation, font definitions and generic utilities. Domain-specific JavaScript and CSS are imported from module asset entry points by the Vite entry points.

Materials uses the shared action button and admin drawer components for catalog, draft requisitions, receipts and issues. Its drawer content and AJAX editor stay inside Materials. Only draft requisitions can be edited; posted stock movements remain immutable.

Construction uses the same shared action button, drawer, status badge and data table components. Its module owns the milestone/site update fields, photo editor, permissions and demo seeder. Demo schedules are labelled and gallery illustrations are explicitly distinguished from current site photographs.

Cross-module calls use explicit imports. AccessControl supplies the shared identity and authorization services. Members uses Finance for statements and receipts. Sales coordinates bookings with Ownership allotments. Website submits contact enquiries through the Sales inquiry model and reads project inventory for public presentation. DemoData coordinates domain services for reproducible sample records.

Module view references use their namespace, such as sales::admin.bookings.index and finance::admin.payments.index. Route names and URLs remain unchanged. The shared sidebar configuration aggregates navigation for the enabled modules.

Migration filenames are retained when moving them into modules. Existing production migration records therefore remain valid. Moving a migration does not rerun it or reset existing data. The module refactor does not invoke demo reset.

Run the frontend build with npm run build and the complete test suite with php artisan test. PHPUnit discovers feature tests in every module. Shared architectural checks remain in tests/Unit.
