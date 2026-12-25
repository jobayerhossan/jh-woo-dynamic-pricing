(() => {
    'use strict';
    const root = document.querySelector('.jh-wdp');
    if (!root) return;
    root.addEventListener('click', e => {
        const button = e.target.closest('[data-confirm]');
        if (button && !window.confirm(button.dataset.confirm)) e.preventDefault();
    });
    const editor = root.querySelector('.jh-editor');
    if (editor) {
        const tiers = editor.querySelector('#jh-tiers');
        const field = name => editor.elements.namedItem(name);
        const precision = Math.max(0, Math.min(20, Number(jhWdp.precision) || 0));
        const money = value => {
            try { return new Intl.NumberFormat(undefined, {style:'currency', currency:jhWdp.currency, minimumFractionDigits:precision, maximumFractionDigits:precision}).format(value); }
            catch { return jhWdp.currency + ' ' + value.toFixed(precision); }
        };
        let index = tiers.children.length, dirty = false;
        const round = number => Math.round((number + Number.EPSILON) * 10 ** precision) / 10 ** precision;
        function update() {
            const type = field('rule[type]').value;
            const rows = [...tiers.querySelectorAll('.jh-tier-row')].map(row => {
                const [min,max,value] = row.querySelectorAll('input');
                return { min:Number(min.value), max:max.value === '' ? Infinity : Number(max.value), value:Number(value.value), empty:!min.value || value.value === '' };
            }).sort((a,b)=>a.min-b.min);
            let error = '';
            if (!rows.length) error='Add at least one pricing tier.';
            if (rows.length > 100) error='Maximum 100 tiers per rule.';
            if (editor.querySelectorAll('.jh-selected input[type=hidden]').length > 500) error='Maximum 500 selections per rule.';
            rows.forEach((r,i) => {
                if (r.empty || !Number.isInteger(r.min) || r.min<1 || (!Number.isInteger(r.max) && r.max!==Infinity) || r.max<r.min || !Number.isFinite(r.value) || r.value<0 || (type==='percent'&&r.value>100)) error='Enter valid quantities and discount values.';
                if (i && rows[i-1].max >= r.min) error='Pricing tiers cannot overlap.';
            });
            editor.querySelector('#jh-tier-error').textContent=error;
            const base = Math.max(0, Number(field('preview_price').value)||0);
            const qty = Math.max(1, Math.floor(Number(field('preview_qty').value)||1));
            const tier = !error && rows.find(r=>qty>=r.min&&qty<=r.max);
            let price=base;
            if (tier) price=Math.max(0,Math.min(base,round(type==='percent'?base*(1-tier.value/100):type==='amount'?base-tier.value:tier.value)));
            editor.querySelector('#jh-unit').textContent=money(price);
            editor.querySelector('#jh-original').textContent=money(base);
            editor.querySelector('#jh-total').textContent=money(price*qty);
            editor.querySelector('#jh-savings').textContent=money(Math.max(0,(base-price)*qty));
            editor.querySelector('#jh-applicable').textContent=tier?'Tier: '+tier.min+(tier.max===Infinity?'+':'–'+tier.max):'No applicable tier';
            return !error;
        }
        function syncVisibility() {
            const target=field('rule[target]').value;
            editor.querySelectorAll('.jh-picker').forEach(p=>p.hidden=!(p.dataset.kind===target||p.dataset.kind.startsWith('exclude_')));
            editor.querySelector('.jh-role-list').hidden=field('rule[customer]').value!=='roles';
        }
        editor.addEventListener('input',()=>{dirty=true;update();syncVisibility();});
        editor.addEventListener('change',()=>{dirty=true;update();syncVisibility();});
        editor.addEventListener('submit',e=>{if(!update()){e.preventDefault();editor.querySelector('#jh-tier-error').scrollIntoView({block:'center'});}else dirty=false;});
        window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
        editor.querySelector('#jh-add-tier').addEventListener('click',()=>{
            if (tiers.children.length >= 100) { window.alert('Maximum 100 tiers per rule.'); return; }
            const row=document.createElement('div'); row.className='jh-tier-row';
            [['min','Min qty'],['max','Max qty'],['value','Value']].forEach(([key,label])=>{
                const l=document.createElement('label'); l.textContent=label;
                const input=document.createElement('input');input.type='number';input.name='rule[tiers]['+index+']['+key+']';input.min=key==='value'?'0':'1';input.step=key==='value'?'any':'1';input.required=key!=='max';if(key==='max')input.placeholder='Unlimited';l.append(input);row.append(l);
            });
            const remove=document.createElement('button');remove.type='button';remove.className='jh-remove';remove.setAttribute('aria-label','Remove pricing tier');remove.textContent='×';row.append(remove);tiers.append(row);index++;dirty=true;update();row.querySelector('input').focus();
        });
        tiers.addEventListener('click',e=>{const btn=e.target.closest('.jh-remove');if(btn){btn.closest('.jh-tier-row').remove();dirty=true;update();}});
        editor.querySelectorAll('.jh-picker').forEach(picker=>{
            const input=picker.querySelector('.jh-search'), results=picker.querySelector('.jh-results'), selected=picker.querySelector('.jh-selected');
            let timer, controller, page=1;
            function chip(item) {
                if (editor.querySelectorAll('.jh-selected input[type=hidden]').length >= 500) { window.alert('Maximum 500 selections per rule.'); return; }
                if([...selected.children].some(n=>n.dataset.id===String(item.id))) return;
                const button=document.createElement('button');button.type='button';button.className='jh-chip';button.dataset.id=item.id;button.textContent=item.name+' ×';button.setAttribute('aria-label','Remove '+item.name);
                const hidden=document.createElement('input');hidden.type='hidden';hidden.name='rule['+picker.dataset.kind+'][]';hidden.value=item.id;button.append(hidden);selected.append(button);dirty=true;
            }
            async function fetchResults(append=false) {
                if(controller)controller.abort();controller=new AbortController();
                if(!append)results.textContent='Searching…';
                try {
                    const params=new URLSearchParams({action:'jh_wdp_search',nonce:jhWdp.nonce,q:input.value,kind:picker.dataset.kind,p:String(page)});
                    const response=await fetch(jhWdp.ajax+'?'+params,{signal:controller.signal,credentials:'same-origin'});
                    const json=await response.json();
                    if(!json.success) throw new Error('Search failed');
                    if(!append)results.replaceChildren(); else results.querySelector('.jh-more')?.remove();
                    json.data.items.forEach(item=>{
                        const b=document.createElement('button');b.type='button';b.textContent=item.name;b.addEventListener('click',()=>{chip(item);results.replaceChildren();input.value='';input.focus();});results.append(b);
                    });
                    if(!json.data.items.length&&!append)results.textContent='No results';
                    if(json.data.more){const b=document.createElement('button');b.className='jh-more';b.type='button';b.textContent='Load more';b.addEventListener('click',()=>{page++;fetchResults(true);});results.append(b);}
                }catch(err){if(err.name!=='AbortError')results.textContent='Unable to search. Try again.';}
            }
            input.addEventListener('input',()=>{clearTimeout(timer);page=1;timer=setTimeout(()=>fetchResults(),250);});
            input.addEventListener('focus',()=>{if(!results.children.length){page=1;fetchResults();}});
            selected.addEventListener('click',e=>{const button=e.target.closest('.jh-chip');if(button){button.remove();dirty=true;input.focus();}});
        });
        syncVisibility();update();
    }
    const copy=root.querySelector('#jh-copy');
    if(copy)copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(root.querySelector('#jh-diagnostic').value);copy.textContent='Copied';}catch{root.querySelector('#jh-diagnostic').select();copy.textContent='Select and copy report';}});
})();
