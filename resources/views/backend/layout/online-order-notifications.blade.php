<div id="online-order-notification" class="alert alert-info shadow position-fixed m-3"
     style="top: 48px; right: 0; z-index: 1050; max-width: calc(100% - 2rem);" hidden>
    <button type="button" class="close ml-3" aria-label="Dismiss online order notification">&times;</button>
    <span role="status" class="font-weight-bold">New online order</span>
    <a class="alert-link ml-2" href="{{ route('online-sales.index') }}">View orders</a>
</div>
<script>
    (function () {
        const badge = document.getElementById('online-orders-count');
        const notification = document.getElementById('online-order-notification');
        const listUrl = @json(route('online-sales.index'));
        const statusUrl = @json(route('online-sales.pending-notifications'));
        let latestOrder = null;
        let pendingCount = null;
        let dismissTimer;

        notification.querySelector('button').addEventListener('click', function () {
            notification.hidden = true;
        });

        async function checkOnlineOrders() {
            try {
                const response = await fetch(statusUrl, {
                    headers: {Accept: 'application/json'},
                    cache: 'no-store'
                });
                if (response.status === 401 || response.status === 403) {
                    return;
                }
                if (response.ok) {
                    const summary = await response.json();
                    const hasNewOrder = latestOrder !== null && summary.latest_pending_id > latestOrder;
                    const countChanged = pendingCount !== null && summary.pending_count !== pendingCount;
                    latestOrder = Math.max(latestOrder ?? 0, summary.latest_pending_id);
                    pendingCount = summary.pending_count;
                    badge.textContent = pendingCount;
                    badge.hidden = pendingCount === 0;
                    badge.setAttribute('aria-label', pendingCount + ' pending online orders');

                    if (hasNewOrder) {
                        notification.hidden = false;
                        clearTimeout(dismissTimer);
                        dismissTimer = setTimeout(() => notification.hidden = true, 15000);
                        new Audio(@json(asset('beep/beep-07.mp3'))).play().catch(() => {});
                    }

                    if ((hasNewOrder || countChanged) && window.location.pathname === new URL(listUrl).pathname
                        && window.jQuery?.fn.dataTable?.isDataTable('#sale-table')) {
                        window.jQuery('#sale-table').DataTable().ajax.reload(null, false);
                    }
                }
            } catch {
                // Retry after a temporary connection failure.
            }
            setTimeout(checkOnlineOrders, 15000);
        }

        checkOnlineOrders();
    })();
</script>
