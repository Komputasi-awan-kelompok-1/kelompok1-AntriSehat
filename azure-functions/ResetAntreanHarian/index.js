// Azure Functions (Timer trigger) - tantangan K05 Tugas Besar 2.
// Memanggil endpoint reset antrean harian AntriSehat setiap 00.00 WIB.
// Jadwal ada di function.json: "0 0 17 * * *" (NCRONTAB, UTC) = 00.00 WIB.
//
// App settings yang dibutuhkan di Function App (nilai TIDAK disimpan di kode):
//   RESET_URL        = https://<web-app>/api/queues/reset-daily
//   STAFF_API_TOKEN  = token yang sama dengan App setting STAFF_API_TOKEN di Web App

module.exports = async function (context, myTimer) {
    const url = process.env.RESET_URL;
    const token = process.env.STAFF_API_TOKEN;
    const startedAt = new Date().toISOString();

    if (!url || !token) {
        throw new Error('App setting RESET_URL dan/atau STAFF_API_TOKEN belum diisi.');
    }

    if (myTimer && myTimer.isPastDue) {
        context.log('Timer dijalankan terlambat (past due); reset tetap aman karena idempoten.');
    }

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 90000);

    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'X-Staff-Token': token, Accept: 'application/json' },
            signal: controller.signal,
        });
        const body = await response.text();

        context.log(`[${startedAt}] POST ${url} -> HTTP ${response.status}`);
        context.log(body.slice(0, 500));

        if (!response.ok) {
            throw new Error(`Reset antrean gagal: HTTP ${response.status}`);
        }
    } finally {
        clearTimeout(timeout);
    }
};
