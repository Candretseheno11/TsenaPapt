<?php
/** Étape 2 : orchestre requête -> modèle -> vue pour la création d'une commande et son détail. */
class OrderController
{
    public static function index(): void
    {
        if (!Flight::roleAccess()->authorize('orders.approve')) return;
        page('orders/index', ['orders' => OrderModel::pendingForApproval()], 'Commandes à valider');
    }

    private static function form(array $old, array $errors): void
    {
        page('orders/form', [
            'old'       => $old,
            'errors'    => $errors,
            'customers' => CustomerModel::allForSelect(),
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

        $r = OrderModel::validate($_POST);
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
        $o = OrderModel::find((int) $id);
        if (!$o) { Flight::notFound(); return; }

        page('orders/show', ['o' => $o, 'lines' => OrderModel::lines((int) $id)], $o['reference']);
    }

    public static function approve($id): void
    {
        if (!Flight::roleAccess()->authorize('orders.approve')) return;
        if (!form_begin()) return;

        if (!OrderModel::approve((int) $id)) {
            flash('error', 'Cette commande est introuvable ou a déjà été validée.');
            Flight::redirect('/orders');
            return;
        }

        AuditLogModel::log(current_user()['id'] ?? null, 'UPDATE', 'order', (int) $id, ['status' => 'payee']);
        flash('success', 'La commande a été validée.');
        Flight::redirect('/orders');
    }
}
