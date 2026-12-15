(() => {
  const api = async (action, data = {}) => {
    const response = await fetch('api.php?action=' + encodeURIComponent(action), {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(data)
    });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Permintaan gagal.');
    return result;
  };
  const toast = message => {
    let el = document.getElementById('demo-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'demo-toast';
      el.style.cssText = 'position:fixed;z-index:9999;bottom:20px;left:50%;transform:translateX(-50%);background:#173d25;color:white;padding:12px 18px;border-radius:12px;max-width:90vw';
      document.body.append(el);
    }
    el.textContent = message;
    el.classList.add('show');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => el.classList.remove('show'), 3200);
  };
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const rupiah = value => new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(value)||0);

  document.querySelectorAll('[data-logout]').forEach(link => link.addEventListener('click', async event => {
    event.preventDefault();
    try { await fetch('auth.php?action=logout', {method:'POST'}); }
    finally { window.location.href = 'landing.php'; }
  }));

  if (location.pathname.endsWith('penjemputan.php')) {
    const form = document.querySelector('form');
    if (form) form.addEventListener('submit', async event => {
      event.preventDefault();
      const fd = new FormData(form);
      try {
        const result = await api('pickup_create', {
          alamat: fd.get('alamat'), tanggal: fd.get('tanggal'), waktu: fd.get('waktu'),
          berat: fd.get('berat'), catatan: fd.get('catatan'), jenis: fd.getAll('jenis')
        });
        toast(result.message + ' Kode: ' + result.code);
        form.reset();
        loadPickupHistory();
      } catch (error) { toast(error.message); }
    });
    loadPickupHistory();
  }
  async function loadPickupHistory() {
    const root = document.querySelector('[data-pickup-history]');
    if (!root) return;
    try {
      const result = await api('dashboard');
      const items = result.pickups || [];
      root.innerHTML = items.length ? items.map(item => `
        <li class="py-4">
          <div class="flex items-center justify-between gap-3">
            <p class="font-semibold">${esc(new Date(item.tanggal_penjemputan+'T00:00:00').toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'short',year:'numeric'}))}</p>
            <span class="shrink-0 rounded-full bg-ios-fill px-2.5 py-0.5 text-xs font-semibold">${esc(item.status)}</span>
          </div>
          <p class="mt-1 text-sm text-gray-500">${esc(item.rentang_waktu)} · ${esc(item.jenis || 'Jenis sampah belum dirinci')} · ${esc(item.perkiraan_berat)}</p>
          <p class="text-xs text-gray-400">${esc(item.kode_permintaan)}</p>
        </li>`).join('') : '<li class="py-5 text-sm text-gray-500">Belum ada riwayat penjemputan.</li>';
    } catch (error) { root.innerHTML = '<li class="py-4 text-sm text-red-600">Riwayat belum dapat dimuat.</li>'; }
  }

  if (location.pathname.endsWith('profil.php')) {
    fetch('api.php?action=dashboard', {method:'POST',headers:{'Content-Type':'application/json'},body:'{}'})
      .then(r=>r.json()).then(d=>{
        if(!d.success) return;
        const p=d.profile||{};
        for(const [name,value] of Object.entries({nama:p.nama_warga,hp:p.no_hp,email:p.email,alamat:p.alamat})) {
          const input=document.querySelector(`form [name="${name}"]`);
          if(input && value!==null && value!==undefined) input.value=value;
        }
        const prefs=d.preferences||{};
        Object.entries(prefs).forEach(([name,value])=>{const input=document.querySelector(`[data-preferences] [name="${name}"]`);if(input)input.checked=Number(value)===1;});
        const account=d.bankAccount;
        if(account){const bank=document.querySelector('[data-bank-form] [name="bank"]');const number=document.querySelector('[data-bank-form] [name="rekening"]');if(bank)bank.value=account.nama_bank_ewallet||'';if(number)number.value=account.nomor_tujuan||'';}
      }).catch(()=>{});
    const forms=[...document.querySelectorAll('form')];
    if(forms[0]) forms[0].addEventListener('submit',async event=>{
      event.preventDefault();const f=new FormData(event.currentTarget);
      try { const d=await api('profile_update',{nama:f.get('nama'),hp:f.get('hp'),email:f.get('email'),alamat:f.get('alamat')});toast(d.message); }
      catch(e){toast(e.message);}
    });
    if(forms[1]) forms[1].addEventListener('submit',async event=>{
      event.preventDefault();const f=new FormData(event.currentTarget);
      try { const d=await api('password_change',{sandi_lama:f.get('sandi_lama'),sandi_baru:f.get('sandi_baru'),sandi_konfirmasi:f.get('sandi_konfirmasi')});toast(d.message);event.currentTarget.reset(); }
      catch(e){toast(e.message);}
    });
    const prefRoot=document.querySelector('[data-preferences]');
    if(prefRoot) prefRoot.addEventListener('change',async()=>{
      const payload={};['notif_saldo','notif_penarikan','notif_penjemputan','notif_tarif'].forEach(name=>{const el=prefRoot.querySelector(`[name="${name}"]`);payload[name]=!!el?.checked;});
      try{const result=await api('preferences_update',payload);toast(result.message);}catch(error){toast(error.message);}
    });
    const bankForm=document.querySelector('[data-bank-form]');
    if(bankForm) bankForm.addEventListener('submit',async event=>{
      event.preventDefault();const f=new FormData(bankForm);
      try{const result=await api('bank_account_save',{bank:f.get('bank'),rekening:f.get('rekening')});toast(result.message);}
      catch(error){toast(error.message);}
    });
  }

  if (location.pathname.endsWith('index.php')) {
    api('dashboard').then(d=>{
      const account=d.bankAccount;
      if(account){
        const form=[...document.querySelectorAll('form')].find(x=>x.querySelector('[name="nominal"]'));
        const bank=form?.querySelector('[name="bank"]'), number=form?.querySelector('[name="rekening"]');
        if(bank)bank.value=account.nama_bank_ewallet||'';
        if(number)number.value=account.nomor_tujuan||'';
      }
    }).catch(()=>{});
    const form=[...document.querySelectorAll('form')].find(x=>x.querySelector('[name="nominal"]'));
    if(form) form.addEventListener('submit',async event=>{
      event.preventDefault();const d=new FormData(form);
      if(d.get('rekening')!==d.get('rekening_konfirmasi')) return toast('Konfirmasi nomor rekening tidak sama.');
      try {
        const result=await api('withdrawal_create',{metode:'transfer_bank',bank:d.get('bank'),pemilik:d.get('pemilik')||'Pemilik akun',rekening:d.get('rekening'),nominal:d.get('nominal')});
        toast(result.message);form.reset();
        const response=await api('dashboard');
        const balance=document.querySelector('#saldo-balance');
        const available=document.querySelector('#withdraw-balance');
        if(balance)balance.textContent=rupiah(response.profile.saldo);
        if(available)available.textContent=rupiah(response.profile.saldo);
      } catch(error){toast(error.message);}
    });
  }

  document.querySelectorAll('[data-live-catalog]').forEach(async root=>{
    try {
      const response=await fetch('api.php?action=catalog');
      const result=await response.json();
      if(!response.ok||!result.success) return;
      const iconFor=name=>{
        const n=String(name).toLowerCase();
        if(n.includes('plastik'))return 'i-bottle';
        if(n.includes('kertas'))return 'i-paper';
        if(n.includes('kardus'))return 'i-box';
        if(n.includes('kaleng'))return 'i-can';
        if(n.includes('logam')||n.includes('besi'))return 'i-metal';
        if(n.includes('kaca')||n.includes('botol'))return 'i-glass';
        if(n.includes('elektronik'))return 'i-chip';
        return 'i-box';
      };
      root.innerHTML=(result.categories||[]).map(category=>`
        <article class="card">
          <span class="icon-tile"><svg class="ic h-6 w-6" aria-hidden="true"><use href="#${iconFor(category.nama_kategori)}"/></svg></span>
          <h2 class="mt-5 text-lg font-semibold">${esc(category.nama_kategori)}</h2>
          <p class="mt-1 text-[15px] leading-relaxed text-gray-600">${esc(category.deskripsi||'Sampah yang diterima sesuai kategori ini.')}</p>
          <p class="mt-5"><span class="text-3xl font-bold tracking-tight">${rupiah(category.harga_per_kg)}</span><span class="text-gray-500"> / ${esc(category.satuan||'kg')}</span></p>
        </article>`).join('') || '<p class="col-span-full py-8 text-center text-gray-500">Belum ada kategori sampah aktif.</p>';
    } catch(error) { toast('Katalog belum dapat dimuat dari database.'); }
  });
})();
