<?php
/** Étape 2 : orchestre requête -> modèle -> vue pour la création d'un client et sa fiche. */
class CustomerController
{
    public static function newForm(): void
    {
        if (!Flight::roleAccess()->authorize('customers.manage')) return;
        page('form', ['c' => [], 'errors' => []], 'Nouveau client');
    }

    public static function create(): void
    {
        if (!Flight::roleAccess()->authorize('customers.manage')) return;
        if (!form_begin()) return;

        [$d, $errors] = CustomerModel::validate($_POST);
        if (!$errors && $d['email'] !== null && CustomerModel::emailTaken($d['email'])) {
            $errors['email'] = 'Un client actif utilise déjà cette adresse e-mail.';
        }
        if ($errors) {                                                    // on réaffiche la saisie, rien n'est perdu
            page('form', ['c' => $_POST, 'errors' => $errors], 'Nouveau client');
            return;
        }

        try {
            $id = CustomerModel::create($d, (int) current_user()['id']);
        } catch (Throwable $e) {
            error_log($e->getMessage());                                  // détail technique dans les logs seulement
            page('form', ['c' => $_POST, 'errors' => ['name' => "Le client n'a pas pu être enregistré, réessayez."]], 'Nouveau client');
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'CREATE', 'customer', $id, ['name' => $d['name']]);
        flash('success', 'Client « ' . $d['name'] . ' » créé.');
        form_done('/customers/' . $id);
    }

    public static function show($id): void
    {
        if (!Flight::roleAccess()->authorize('customers.manage')) return;
        $c = CustomerModel::findActive((int) $id);
        if (!$c) { Flight::notFound(); return; }                          // identifiant inexistant => 404

        $pageNumber = pagination_page();
        if ($pageNumber === null) return;
        $results = OrderModel::forCustomer((int) $id, $pageNumber);
        page('show', ['c' => $c, 'orders' => $results['rows'], 'pagination' => $results], $c['name']);
    }
}
