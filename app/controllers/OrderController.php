<?php
/** Étape 2 : orchestre requête -> modèle -> vue pour la création d'une commande et son détail. */
class OrderController
{
    public static function index(): void
    {
        $user = current_user();
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false ? 1 : max(1, $page);
        if ($user !== null && $user['role'] === 'utilisateur') {
            if (!Flight::roleAccess()->authorize('orders.view')) return;
            $filters = self::listFiltersFromRequest();
            if ($filters === null) return;
            page('orders/customer-index', [
                'orders' => OrderModel::forUser((int) $user['id'], $filters, $page),
                'filters' => $filters,
                'statuses' => OrderModel::STATUSES,
                'sorts' => OrderModel::SORTS,
            ], 'Mes commandes');
            return;
        }

        if (!Flight::roleAccess()->authorize('orders.approve')) return;
        $filters = self::listFiltersFromRequest();
        if ($filters === null) return;
        page('orders/index', [
            'orders' => OrderModel::allForStaff($filters, $page),
            'filters' => $filters,
            'statuses' => OrderModel::STATUSES,
            'sorts' => OrderModel::SORTS,
        ], 'Toutes les commandes');
    }

    private static function listFiltersFromRequest(): ?array
    {
        $status = $_GET['status'] ?? '';
        $sort = $_GET['sort'] ?? 'date_desc';
        if (
            !is_string($status)
            || $status !== '' && !array_key_exists($status, OrderModel::STATUSES)
            || !is_string($sort)
            || !array_key_exists($sort, OrderModel::SORTS)
        ) {
            Flight::response()->status(400);
            Flight::response()->write('Les filtres de commandes sont invalides.');
            return null;
        }

        return ['status' => $status, 'sort' => $sort];
    }

    private static function form(array $old, array $errors): void
    {
        $user = current_user();
        $customers = CustomerModel::allForSelect();
        $fixedCustomer = null;
        if ($user !== null && $user['role'] === 'utilisateur') {
            $customer = CustomerModel::forUserAccount((int) $user['id']);
            if ($customer === null) {
                Flight::response()->status(403);
                Flight::response()->write('Aucune fiche client n’est liée à ce compte.');
                return;
            }
            $customers = [$customer];
            $fixedCustomer = $customer;
            $old['customer_id'] = (int) $customer['id'];
        }

        page('orders/form', [
            'old'       => $old,
            'errors'    => $errors,
            'customers' => $customers,
            'fixedCustomer' => $fixedCustomer,
            'products'  => ProductModel::availableForOrder(),
        ], 'Nouvelle commande');
    }

    public static function newForm(): void
    {
        if (!Flight::roleAccess()->authorize('orders.create')) return;
        self::form(['customer_id' => (int) ($_GET['customer_id'] ?? 0), 'note' => '', 'lines' => []], []);
    }

    public static function create(): void
    {
        if (!Flight::roleAccess()->authorize('orders.create')) return;
        if (!form_begin()) return;

        $input = $_POST;
        $user = current_user();
        if ($user !== null && $user['role'] === 'utilisateur') {
            $customer = CustomerModel::forUserAccount((int) $user['id']);
            if ($customer === null) {
                Flight::response()->status(403);
                Flight::response()->write('Aucune fiche client n’est liée à ce compte.');
                return;
            }
            $input['customer_id'] = (int) $customer['id'];
        }

        $r = OrderModel::validate($input);
        if ($r['errors']) { self::form($r['old'], $r['errors']); return; }

        try {
            $order = OrderModel::create($r['data']['customer_id'], (int) current_user()['id'],
                                        $r['data']['note'], $r['data']['lines'], $r['products']);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            self::form($r['old'], ['lines' => "La commande n'a pas pu être enregistrée. Aucune donnée n'a été modifiée, réessayez."]);
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'CREATE', 'order', $order['id'], ['reference' => $order['reference']]);
        flash('success', 'Commande ' . $order['reference'] . ' créée.');
        form_done('/orders/' . $order['id']);
    }

    public static function show($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.view')) return;
        $user = current_user();
        $o = $user !== null && $user['role'] === 'utilisateur'
            ? OrderModel::findForUser((int) $id, (int) $user['id'])
            : OrderModel::find((int) $id);
        if (!$o) { Flight::notFound(); return; }

        page('orders/show', [
            'o' => $o,
            'lines' => OrderModel::lines((int) $id),
            'history' => OrderModel::statusHistory((int) $id),
            'transitions' => OrderModel::STATUS_TRANSITIONS[$o['status']] ?? [],
        ], $o['reference']);
    }

    public static function approve($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.approve')) return;
        if (!form_begin()) return;

        $orderId = (int) $id;
        $order = OrderModel::find($orderId);
        if ($order === null || !OrderModel::approve($orderId, (int) current_user()['id'])) {
            flash('error', 'Cette commande est introuvable ou sa transition de statut est interdite.');
            Flight::redirect('/orders');
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'STATUS_CHANGE', 'order', $orderId, [
            'reference' => $order['reference'],
            'from' => $order['status'],
            'to' => 'payee',
        ]);
        flash('success', 'La commande a été validée.');
        Flight::redirect('/orders');
    }

    public static function updateStatus($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.approve')) return;
        if (!form_begin()) return;

        $orderId = (int) $id;
        $newStatus = (string) ($_POST['status'] ?? '');
        $order = OrderModel::find($orderId);
        if ($order === null || !isset(OrderModel::STATUSES[$newStatus])) {
            flash('error', 'Commande ou statut invalide.');
            Flight::redirect('/orders/' . $orderId);
            return;
        }
        if (!OrderModel::changeStatus($orderId, $newStatus, (int) current_user()['id'])) {
            flash('error', 'Transition de statut non autorisée.');
            Flight::redirect('/orders/' . $orderId);
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'STATUS_CHANGE', 'order', $orderId, [
            'reference' => $order['reference'],
            'from' => $order['status'],
            'to' => $newStatus,
        ]);
        flash('success', 'Le statut de la commande a été mis à jour.');
        Flight::redirect('/orders/' . $orderId);
    }

    public static function delete($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.delete')) return;
        if (!form_begin()) return;

        $orderId = (int) $id;
        $order = OrderModel::find($orderId);
        if ($order === null || !OrderModel::softDelete($orderId)) {
            flash('error', 'Cette commande est introuvable ou déjà supprimée.');
            Flight::redirect('/orders');
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'DELETE', 'order', $orderId, [
            'reference' => $order['reference'],
        ]);
        flash('success', 'La commande ' . $order['reference'] . ' a été placée dans la corbeille.');
        Flight::redirect('/orders');
    }

    public static function deletePermanently($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.delete_permanently')) return;
        if (!form_begin()) return;

        $orderId = (int) $id;
        $order = OrderModel::find($orderId);
        if ($order === null || !OrderModel::deletePermanently($orderId)) {
            flash('error', 'Cette commande est introuvable ou déjà supprimée.');
            Flight::redirect('/orders');
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'PURGE', 'order', $orderId, [
            'reference' => $order['reference'],
        ]);
        flash('success', 'La commande ' . $order['reference'] . ' et ses lignes ont été supprimées définitivement.');
        Flight::redirect('/orders');
    }
}
