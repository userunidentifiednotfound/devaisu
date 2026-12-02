<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;

/**
 * Finance overview: manually recorded income/expenditure plus event registration
 * payments collected through Razorpay. Aggregation is done in PHP with plain
 * SELECTs so the same code works on MySQL and SQLite.
 */
final class AdminFinanceController extends Controller
{
    public function index(): string
    {
        $currentYear = (int) date('Y');
        $year = (int) ($_GET['year'] ?? $currentYear);
        if ($year < 2000 || $year > 2100) {
            $year = $currentYear;
        }
        $month = (int) ($_GET['month'] ?? date('n'));
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }

        $from = ($year - 5) . '-01-01';
        $entries = Database::fetchAll(
            'SELECT id, entry_type, category, title, amount, entry_date, reference FROM finance_entries
             WHERE entry_date >= ? ORDER BY entry_date DESC, id DESC',
            [$from]
        );
        $payments = Database::fetchAll(
            "SELECT amount, COALESCE(paid_at, created_at) AS paid_on FROM event_registrations
             WHERE status = 'paid' AND COALESCE(paid_at, created_at) >= ?",
            [$from]
        );

        $monthly = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthly[$m] = ['event' => 0.0, 'income' => 0.0, 'expense' => 0.0];
        }
        $yearly = [];
        foreach ($entries as $entry) {
            $entryYear = (int) substr((string) $entry['entry_date'], 0, 4);
            $entryMonth = (int) substr((string) $entry['entry_date'], 5, 2);
            $amount = (float) $entry['amount'];
            $type = $entry['entry_type'] === 'income' ? 'income' : 'expense';
            $yearly[$entryYear][$type] = ($yearly[$entryYear][$type] ?? 0) + $amount;
            if ($entryYear === $year && isset($monthly[$entryMonth])) {
                $monthly[$entryMonth][$type] += $amount;
            }
        }
        foreach ($payments as $payment) {
            $paidOn = (string) $payment['paid_on'];
            $paymentYear = (int) substr($paidOn, 0, 4);
            $paymentMonth = (int) substr($paidOn, 5, 2);
            $amount = (float) $payment['amount'];
            $yearly[$paymentYear]['event'] = ($yearly[$paymentYear]['event'] ?? 0) + $amount;
            if ($paymentYear === $year && isset($monthly[$paymentMonth])) {
                $monthly[$paymentMonth]['event'] += $amount;
            }
        }

        $years = [];
        for ($i = 0; $i < 4; $i++) {
            $years[] = $currentYear - $i;
        }
        foreach (array_keys($yearly) as $knownYear) {
            $years[] = (int) $knownYear;
        }
        $years = array_values(array_unique($years));
        rsort($years);
        $years = array_slice($years, 0, 6);
        if (!in_array($year, $years, true)) {
            $years[] = $year;
            rsort($years);
        }

        $rows = [];
        $totals = ['event' => 0.0, 'income' => 0.0, 'expense' => 0.0];
        foreach ($monthly as $m => $values) {
            $totalIncome = $values['event'] + $values['income'];
            $rows[] = [
                'month'        => $m,
                'event'        => $values['event'],
                'income'       => $values['income'],
                'total_income' => $totalIncome,
                'expense'      => $values['expense'],
                'net'          => $totalIncome - $values['expense'],
            ];
            $totals['event'] += $values['event'];
            $totals['income'] += $values['income'];
            $totals['expense'] += $values['expense'];
        }
        $totals['total_income'] = $totals['event'] + $totals['income'];
        $totals['net'] = $totals['total_income'] - $totals['expense'];

        $yearlyRows = [];
        foreach ($years as $knownYear) {
            $event = (float) ($yearly[$knownYear]['event'] ?? 0);
            $income = (float) ($yearly[$knownYear]['income'] ?? 0);
            $expense = (float) ($yearly[$knownYear]['expense'] ?? 0);
            $yearlyRows[] = [
                'year'         => $knownYear,
                'event'        => $event,
                'income'       => $income,
                'total_income' => $event + $income,
                'expense'      => $expense,
                'net'          => $event + $income - $expense,
            ];
        }

        $maxMonthly = 1.0;
        foreach ($rows as $row) {
            $maxMonthly = max($maxMonthly, $row['total_income'], $row['expense']);
        }

        return $this->admin('finance/index', [
            'title'      => 'Finance',
            'year'       => $year,
            'month'      => $month,
            'years'      => $years,
            'rows'       => $rows,
            'yearlyRows' => $yearlyRows,
            'totals'     => $totals,
            'selected'   => $rows[$month - 1],
            'maxMonthly' => $maxMonthly,
            'recent'     => Database::fetchAll('SELECT * FROM finance_entries ORDER BY entry_date DESC, id DESC LIMIT 8'),
        ]);
    }
}
