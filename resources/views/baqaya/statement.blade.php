<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Statement - {{ $customer->name }}</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        /* Base Styles */
        body { background: #f3f4f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; display: flex; flex-direction: column; align-items: center; }
        
        /* The Image Container */
        #statement-card {
            width: 800px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            overflow: hidden;
            position: relative;
        }

        /* Header (Green) */
        .header { background: #22c55e; padding: 20px; display: flex; justify-content: space-between; align-items: center; color: #fff; }
        .header h1 { margin: 0; font-size: 24px; font-weight: bold; display: flex; align-items: center; gap: 10px; }
        .header .status { background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; font-size: 14px; font-weight: bold; }

        /* Customer Info */
        .info-section { padding: 25px; }
        .customer-title { font-size: 22px; font-weight: bold; color: #166534; margin-bottom: 20px; }
        
        .info-grid { display: flex; gap: 15px; margin-bottom: 25px; }
        .info-box { flex: 1; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px; display: flex; align-items: center; gap: 15px; }
        .info-box .icon { width: 40px; height: 40px; background: #22c55e; color: #fff; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 20px; }
        .info-box .data p { margin: 0; font-size: 12px; color: #64748b; font-weight: bold; text-transform: uppercase; }
        .info-box .data h3 { margin: 2px 0 0; font-size: 16px; color: #1e293b; }

        /* Table */
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #f1f5f9; padding: 12px; text-align: left; font-size: 12px; color: #475569; text-transform: uppercase; border-bottom: 2px solid #cbd5e1; }
        td { padding: 12px; border-bottom: 1px solid #e2e8f0; font-size: 14px; color: #1e293b; }
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: bold; }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-due { background: #fef08a; color: #854d0e; }

        /* Bottom Section (Baqaya & Message) */
        .bottom-section { display: flex; gap: 20px; padding: 0 25px 25px; }
        .total-baqaya { flex: 1; background: #22c55e; border-radius: 12px; padding: 25px; color: #fff; display: flex; flex-direction: column; justify-content: center; }
        .total-baqaya p { margin: 0 0 10px; font-size: 14px; font-weight: bold; }
        .total-baqaya h2 { margin: 0; font-size: 42px; font-weight: bold; }
        
        .message-preview { flex: 1.5; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; }
        .message-preview h3 { margin: 0 0 10px; font-size: 14px; color: #475569; display: flex; align-items: center; gap: 8px; }
        .message-preview p { margin: 0; font-size: 13px; color: #1e293b; line-height: 1.6; background: #dcfce7; padding: 15px; border-radius: 8px; border: 1px dashed #22c55e; }

        /* Action Buttons */
        .actions { padding: 20px 25px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: center; gap: 15px; }
        .btn { padding: 12px 25px; border-radius: 8px; font-weight: bold; font-size: 15px; border: none; cursor: pointer; transition: 0.2s; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-green { background: #22c55e; color: #fff; }
        .btn-green:hover { background: #16a34a; }
        .btn-white { background: #fff; color: #1e293b; border: 1px solid #cbd5e1; }
        .btn-white:hover { background: #f1f5f9; }

        #loading { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 999; justify-content: center; align-items: center; color: #fff; font-size: 20px; font-weight: bold; flex-direction: column; gap: 15px; }
    </style>
</head>
<body>

    {{-- Loading Overlay --}}
    <div id="loading">
        <div class="animate-spin rounded-full h-12 w-12 border-4 border-white border-t-transparent"></div>
        <span>Please wait, image generate & save ho rahi hai...</span>
    </div>

    {{-- 📸 YEH WO CARD HAI JO IMAGE BANEGA --}}
    <div id="statement-card">
        
        {{-- Header --}}
        <div class="header">
            <h1>
                <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Customer Statement <span style="font-size:16px; opacity:0.8;">بقایا سٹیٹمنٹ</span>
            </h1>
            <div class="status">Status: Active</div>
        </div>

        {{-- Body --}}
        <div class="info-section">
            <div class="customer-title">Customer Statement - {{ $customer->name }}</div>
            
            <div class="info-grid">
                <div class="info-box">
                    <div class="icon">👤</div>
                    <div class="data">
                        <p>Name / نام</p>
                        <h3>{{ $customer->name }}</h3>
                    </div>
                </div>
                <div class="info-box">
                    <div class="icon">📱</div>
                    <div class="data">
                        <p>WhatsApp Number</p>
                        <h3>{{ $customer->phone ?? 'N/A' }}</h3>
                    </div>
                </div>
                <div class="info-box">
                    <div class="icon">📅</div>
                    <div class="data">
                        <p>Date / تاریخ</p>
                        <h3>{{ now()->format('d-M-Y') }}</h3>
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:10px;">
                <h3 style="margin:0; color:#166534;">Recent Sales / Bills</h3>
                <span style="font-size:12px; color:#64748b;">حالیہ بلوں کی تفصیل</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Bill No / بل نمبر</th>
                        <th>Date / تاریخ</th>
                        <th>Total Amount / کل رقم</th>
                        <th>Paid Amount / ادا شدہ</th>
                        <th>Baqaya / بقایا</th>
                        <th>Status / حالت</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingSales as $sale)
                    <tr>
                        <td style="font-weight:bold;">{{ $sale->invoice_no }}</td>
                        <td>{{ $sale->created_at->format('d-M-Y') }}</td>
                        <td>Rs. {{ number_format($sale->total_amount, 0) }}</td>
                        <td>Rs. {{ number_format($sale->paid_amount, 0) }}</td>
                        <td style="font-weight:bold; color:#dc2626;">Rs. {{ number_format($sale->due_amount, 0) }}</td>
                        <td>
                            @if($sale->due_amount > 0)
                                <span class="status-badge status-due">Baqaya / Rs. {{ number_format($sale->due_amount, 0) }}</span>
                            @else
                                <span class="status-badge status-paid">Paid / ادا شدہ</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Bottom --}}
        <div class="bottom-section">
            <div class="total-baqaya">
                <p>Total Baqaya / مجموعی بقایا</p>
                <h2>Rs. {{ number_format($dueAmount, 0) }}</h2>
                <p style="margin-top:10px; font-size:12px;">Outstanding Amount / بقایا رقم</p>
            </div>
            
            <div class="message-preview">
                <h3>💬 Message Preview / پیغام کا پیش نظارہ</h3>
                <p>
                    السلام علیکم {{ $customer->name }} صاحب، یہ آپ کا بقایا سٹیٹمنٹ ہے۔<br><br>
                    • مجموعی بقایا: Rs. {{ number_format($dueAmount, 0) }}<br>
                    @foreach($pendingSales as $sale)
                        • Bill {{ $sale->invoice_no }}: Rs. {{ number_format($sale->due_amount, 0) }}<br>
                    @endforeach
                    <br>
                    براہ مہربانی جلد از جلد ادائیگی کر دیں۔ شکریہ!
                </p>
            </div>
        </div>

        {{-- Footer --}}
        @php $stmtBrand = \App\Models\SiteSetting::brandContext($customer->tenant_id ?? null); @endphp
        <div class="actions">
            <span style="font-size:12px; color:#64748b; display:flex; align-items:center;">
                Powered by {{ $stmtBrand['full_name'] }}@if($stmtBrand['phone']) · {{ $stmtBrand['phone'] }}@endif
            </span>
        </div>
    </div>

    {{-- 🛠️ ACTION BUTTONS (Yeh image mein nahi aayenge) --}}
    <div style="position:fixed; bottom:20px; left:50%; transform:translateX(-50%); display:flex; gap:10px; background:#fff; padding:15px; border-radius:10px; box-shadow:0 -4px 10px rgba(0,0,0,0.1); z-index:100;" id="action-buttons">
        <button class="btn btn-white" onclick="window.close()">Close</button>
        <button class="btn btn-white" onclick="downloadImage()">📥 Download Image</button>
        <button class="btn btn-green" onclick="sendToWhatsApp()">
            <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            Save & Open WhatsApp
        </button>
    </div>

    <script>
        // Statement auto-download helper (no missing route)
        function autoSaveImage() {
            console.log('Statement ready for screenshot/download.');
        }

        // Page load hote hi auto-save trigger karein
        window.addEventListener('load', function() {
            setTimeout(autoSaveImage, 500);
        });

        // 📸 Image Download Function
        function downloadImage() {
            const card = document.getElementById('statement-card');
            const btnContainer = document.getElementById('action-buttons');
            
            btnContainer.style.display = 'none';

            html2canvas(card, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff'
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'Statement-{{ $customer->name }}-{{ now()->format("d-M-Y") }}.png';
                link.href = canvas.toDataURL('image/png');
                link.click();

                btnContainer.style.display = 'flex';
            }).catch(err => {
                alert('Image generate nahi ho saki. Error: ' + err);
                btnContainer.style.display = 'flex';
            });
        }

        // 💬 WhatsApp Open Function
        function sendToWhatsApp() {
            // Text generate karein
            const phone = "{{ preg_replace('/[^0-9]/', '', $customer->phone ?? '') }}";
            let formattedPhone = phone;
            if (formattedPhone.startsWith('0')) {
                formattedPhone = '92' + formattedPhone.substring(1);
            }

            const brandName = @json($stmtBrand['full_name']);
            const text = `السلام علیکم {{ $customer->name }} صاحب،\n\nYeh aapka Baqaya Statement hai.\n*Total Baqaya: Rs. {{ number_format($dueAmount, 0) }}*\n\nShukriya!\n- ${brandName}`;

            const waUrl = `https://wa.me/${formattedPhone}?text=${encodeURIComponent(text)}`;
            window.open(waUrl, '_blank');
        }
    </script>
</body>
</html>