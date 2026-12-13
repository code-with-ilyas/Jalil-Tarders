<!-- WhatsApp Modal (Urdu Text Reminder) -->
<div id="whatsappModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="bg-[#0A2540] border-b-2 border-[#E11D2E] px-6 py-4 flex items-center justify-between">
            <h3 class="text-lg font-black text-white flex items-center gap-2" style="color:#ffffff;">
                <svg class="w-5 h-5 text-[#00A651]" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Send Baqaya Reminder
            </h3>
            <button type="button" onclick="document.getElementById('whatsappModal').classList.add('hidden')" class="text-white/80 hover:text-white font-black text-lg">✕</button>
        </div>
        <div class="p-6">
            <input type="hidden" id="wa_customer_id">
            <input type="hidden" id="wa_customer_name">

            <div class="mb-3">
                <label for="wa_phone" class="block text-sm font-bold text-[#0A2540] mb-1">Mobile Number</label>
                <input type="text" id="wa_phone" class="w-full border-2 border-slate-200 rounded-lg p-2.5 font-bold bg-slate-50 text-[#0A2540]" readonly>
            </div>

            <div class="mb-3">
                <label for="wa_amount" class="block text-sm font-bold text-[#0A2540] mb-1">Total Pending (Rs.)</label>
                <input type="number" id="wa_amount" class="w-full border-2 border-slate-200 focus:border-[#E11D2E] focus:ring-4 focus:ring-red-200 rounded-lg p-2.5 font-bold outline-none transition bg-slate-50 focus:bg-white text-gray-900" placeholder="0">
            </div>

            <div class="mb-4 p-4 bg-white rounded-xl text-sm text-[#0A2540] border-2 border-slate-200 text-right leading-7" dir="rtl">
                <div class="font-black text-[#0A2540]">السلام علیکم،</div>
                <div>آپ کے اوپر <strong>جلیل ٹریڈرز</strong> کا ٹوٹل بقایا جات <strong>Rs: <span id="wa_preview_amount" class="text-[#E11D2E]">0</span>/-</strong> ہے۔ براہِ کرم ادائیگی کر دیں۔ شکریہ!</div>
                <div class="mt-1 font-black text-[#E11D2E]">بقایا جات = Rs: <span id="wa_preview_amount_bottom">0</span>/-</div>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('whatsappModal').classList.add('hidden')" class="w-1/2 border-2 border-slate-200 hover:bg-gray-50 text-[#0A2540] py-3 rounded-xl font-bold transition">Cancel</button>
                <button type="button" onclick="openDirectWhatsAppText()" class="w-1/2 bg-[#00A651] hover:bg-[#007A3D] text-white py-3 rounded-xl font-black transition shadow-lg shadow-green-200">Send on WhatsApp</button>
            </div>
        </div>
    </div>
</div>

<script>
    function openWhatsAppModal(id, name, phone, amount) {
        document.getElementById('wa_customer_id').value = id;
        document.getElementById('wa_customer_name').value = name;
        document.getElementById('wa_phone').value = phone || '';
        document.getElementById('wa_amount').value = Math.round(parseFloat(amount || 0));
        const formatted = Math.round(parseFloat(amount || 0)).toLocaleString('en-US');
        document.getElementById('wa_preview_amount').innerText = formatted;
        document.getElementById('wa_preview_amount_bottom').innerText = formatted;
        document.getElementById('whatsappModal').classList.remove('hidden');
    }

    document.getElementById('wa_amount')?.addEventListener('input', function() {
        const formatted = Math.round(parseFloat(this.value || 0)).toLocaleString('en-US');
        document.getElementById('wa_preview_amount').innerText = formatted;
        document.getElementById('wa_preview_amount_bottom').innerText = formatted;
    });

    function openDirectWhatsAppText() {
        let phone = (document.getElementById('wa_phone').value || '').replace(/[^0-9]/g, '');
        if (!phone) {
            alert('Customer phone number missing.');
            return;
        }
        if (phone.startsWith('0')) {
            phone = '92' + phone.substring(1);
        } else if (phone.length === 10 && phone.startsWith('3')) {
            phone = '92' + phone;
        }

        const name = document.getElementById('wa_customer_name').value || '';
        const rawAmount = parseFloat(document.getElementById('wa_amount').value || 0);
        if (rawAmount <= 0) {
            alert('Please enter a valid amount.');
            return;
        }
        const amountStr = Math.round(rawAmount).toLocaleString('en-US');
        const dateStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).replace(/ /g, '-');
        const displayPhone = document.getElementById('wa_phone').value || 'N/A';

        const waBrandName = @json(\App\Models\SiteSetting::brandContext()['full_name']);
        const text = `*${waBrandName}*\n`
            + `━━━━━━━━━━━━━━━━━━\n`
            + `*تاریخ:* ${dateStr}\n`
            + `*کسٹمر:* ${name}\n`
            + `*موبائل نمبر:* ${displayPhone}\n`
            + `*ٹوٹل بقایا:* Rs: ${amountStr}/-\n`
            + `━━━━━━━━━━━━━━━━━━\n\n`
            + `السلام علیکم،\n`
            + `آپ کے *${waBrandName}* کھاتے میں ٹوٹل بقایا جات *Rs: ${amountStr}/-* درج ہیں۔ شکریہ!\n\n`
            + `*بقایا جات = Rs: ${amountStr}/-*`;

        window.open('https://api.whatsapp.com/send?phone=' + encodeURIComponent(phone) + '&text=' + encodeURIComponent(text), '_blank');
        document.getElementById('whatsappModal').classList.add('hidden');
    }
</script>
