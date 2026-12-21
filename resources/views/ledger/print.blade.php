<!DOCTYPE html>
<html>
    <head>
        <title>{{$account->name}} - {{$ledger->name}}</title>
        <style>
            body{
                font-size: 10px;
            }
            
            section {
                page-break-after: always; /* Start a new page after <section> elements */
            }

            table{
                width: 100%;
            }

            table, figure {
                page-break-inside: avoid; /* Prevent the table from breaking across pages */
            }

            table, tr, td, th {
                border: solid 1px #000000;
                border-collapse: collapse;
            }

            
            th, td {
                vertical-align: text-top;
                padding: 3px;
            }

            .text-center{
                text-align:center;
            }

            .text-right{
                text-align:right;
            }
            
            .mt-10px{
                margin-top:10px !important;
            }
            
            @media print {
                @page {
                    size: A4 portrait;
                    margin: 0.5in;
                }

                body{
                    font-size: 10px;
                }

                section {
                    page-break-after: always; /* Start a new page after <section> elements */
                }

                table{
                    width: 100%;
                }

                table, figure {
                    page-break-inside: avoid; /* Prevent the table from breaking across pages */
                }

                table, tr, td, th {
                    border: solid 1px #000000;
                    border-collapse: collapse;
                }

                th, td {
                    vertical-align: text-top;
                    padding: 3px;
                }

                .text-center{
                    text-align:center;
                }

                .text-right{
                    text-align:right;
                }

                .mt-10px{
                    margin-top:10px !important;
                }

                .no-print {
                    display: none;
                }
            }
        </style>
    </head>

    <body>
            <table>
                <tr>
                    <th width="25%">Account</th>
                    <td colspan="3">{{$account->name}}</td>
                </tr>
                <tr>
                    <th>Ledger Name</th>
                    <td>{{$ledger->name}}</td>
                    <th>Type</th>
                    <td>{{$ledger->LedgerType->text ?? ' - '}}</td>
                </tr>
                <tr>
                    <th width="25%">Status</th>
                    <td>{{$ledger->status}}</td>
                    <th>Unit</th>
                    <td>{{$ledger->unit}}</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td colspan="3">{{$ledger->description}}</td>
                </tr>
            </table>

            <table class="mt-10px">
                <tr>
                    @php 
                        $total_credit   = $total_credit ?? (float) ($ledger->getTotalCredit(['APRV']) ?? 0);
                        $total_debit    = $total_debit ?? (float) ($ledger->getTotalDebit(['APRV']) ?? 0);
                        $total_balance  = $total_balance ?? ($total_credit - $total_debit);
                        $total_entries  = $total_entries ?? (int) ($ledger->getTotalEntries() ?? 0);
                    @endphp
                    <td class="text-center" width="25%">
                        <h3>{{ number_format($total_entries) }}</h3>
                        <p>Entries</p>
                    </td>
                    <td class="text-center" width="25%">
                        <h3>{{ number_format($total_credit, 2) }}</h3>
                        <p>Credit</p>
                    </td>
                    <td class="text-center" width="25%">
                        <h3>{{ number_format($total_debit, 2) }}</h3>
                        <p>Debit</p>
                    </td>
                    <td class="text-center" width="25%">
                        <h3>{{ number_format($total_balance, 2) }}</h3>
                        <p>Balance</p>
                    </td>
                </tr>
            </table>
            <table class="mt-10px">
                <tr>
                    <th class="text-center">Status</th>
                    <th class="text-center">Tag</th>
                    <th>Particular</th>
                    <th class="text-center">Date</th>
                    <th class="text-center">Quantity</th>
                    <th class="text-center">Unit Amount</th>
                    <th class="text-center">(+) Credit</th>
                    <th class="text-center">(-) Debit</th>
                    <th class="text-center">Bal.</th>
                </tr>

                @php
                    $running_balance = $total_balance;
                @endphp
                @foreach($entries as $entry)
                @php
                    $credit = ($entry->type == 'CRED') ? ($entry->quantity * $entry->unit_amount) : 0;
                    $debit  = ($entry->type == 'DEBI') ? ($entry->quantity * $entry->unit_amount) : 0;
                    $row_bal = $running_balance;
                    if ($entry->status == 'APRV') {
                        $running_balance = $running_balance - $credit + $debit;
                    }
                @endphp
                <tr>
                    <td width="7%" class="text-center">{{$entry->status}}</td>
                    <td width="8%" class="text-center">{{$entry->tag}}</td>
                    <td width="30%">{!! nl2br(e($entry->particular)) !!}</td>
                    <td class="text-center">{{$entry->date}}</td>
                    <td class="text-center">{{ number_format($entry->quantity, 2) }}</td>
                    <td class="text-center">{{ number_format($entry->unit_amount, 2) }}</td>
                    <td class="text-right">
                        @if($entry->type == 'CRED')
                            {{ number_format($credit, 2) }}
                        @else
                            0.00
                        @endif
                    </td>
                    <td class="text-right">
                        @if($entry->type == 'DEBI')
                            {{ number_format($debit, 2) }}
                        @else
                            0.00
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($row_bal, 2) }}</td>
                </tr>
                @endforeach
            </table>

            <script>
                window.print();
            </script>
    </body>
</html>