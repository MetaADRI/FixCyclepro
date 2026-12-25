@component('web.layouts.app', ['title' => 'Find providers'])
    <div class="mx-auto max-w-7xl px-4 py-6 pb-28 lg:pb-8 sm:px-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Service discovery</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Find providers near you</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Search your area, compare providers, then send a request.</p>
            </div>
            <a href="/app/requests/new" class="btn-primary w-full sm:w-auto">Request a service</a>
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-[420px_minmax(0,1fr)]">
            <div class="card p-4 sm:p-5">
                <div class="space-y-4">
                    <div>
                        <label class="input-label" for="disc-area">Service area</label>
                        <select id="disc-area" class="input">
                            <option value="">Choose area</option>
                            @foreach($serviceAreas as $a)
                                <option value="{{ $a['id'] }}" data-lat="{{ $a['center_lat'] }}" data-lng="{{ $a['center_lng'] }}" data-radius="{{ $a['default_radius_km'] }}" data-max="{{ $a['max_radius_km'] }}">{{ $a['name'] }}</option>
                            @endforeach
                        </select>
                        <p id="disc-area-msg" class="mt-1 text-xs text-slate-500"></p>
                    </div>
                    <div>
                        <label class="input-label" for="disc-search">Search address / landmark</label>
                        <div class="flex gap-2">
                            <input id="disc-search" class="input" placeholder="e.g. Kabulonga, Lusaka">
                            <button id="disc-search-btn" type="button" class="btn-ghost shrink-0">Search</button>
                        </div>
                        <ul id="disc-results" class="mt-2 hidden overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700"></ul>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button id="disc-use-location" type="button" class="btn-ghost text-sm">Use my location</button>
                        <button id="disc-pin-mode" type="button" class="btn-ghost text-sm">Drop pin on map</button>
                    </div>
                    <div>
                        <label class="input-label" for="disc-neighbourhood">Neighbourhood</label>
                        <select id="disc-neighbourhood" class="input"><option value="">Any neighbourhood</option></select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                        <div>
                            <label class="input-label" for="disc-segment">Service</label>
                            <select id="disc-segment" class="input">
                                <option value="">All services</option>
                                @foreach($segments as $s)
                                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="input-label" for="disc-type">Specific job</label>
                            <select id="disc-type" class="input"><option value="">Any</option>
                                @foreach($serviceTypes as $t)
                                    <option value="{{ $t->id }}" data-segment="{{ $t->segment_id }}">{{ $t->serviceName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="input-label" for="disc-rate-type">Rate type</label>
                            <select id="disc-rate-type" class="input">
                                <option value="any">Any rate type</option>
                                <option value="per_hour">Per hour</option>
                                <option value="per_job">Per completed job</option>
                                <option value="per_day">Per day</option>
                                <option value="per_week">Per week</option>
                                <option value="per_month">Per month</option>
                                <option value="per_quarter">Per quarter</option>
                                <option value="per_year">Per year</option>
                            </select>
                        </div>
                        <div>
                            <label class="input-label" for="disc-work-type">Work type</label>
                            <select id="disc-work-type" class="input">
                                <option value="any">Any work type</option>
                                <option value="piecework">Once-off / piecework</option>
                                <option value="part_time">Part-time</option>
                                <option value="full_time">Full-time</option>
                                <option value="freelance">Freelance</option>
                                <option value="contract">Contract</option>
                            </select>
                        </div>
                        <div>
                            <label class="input-label" for="disc-max-price">Max price (ZMW)</label>
                            <input id="disc-max-price" type="number" min="0" step="1" class="input" placeholder="Any">
                        </div>
                        <div>
                            <label class="input-label" for="disc-min-rating">Min rating</label>
                            <select id="disc-min-rating" class="input">
                                <option value="">Any</option>
                                <option value="4.5">4.5+</option><option value="4">4.0+</option><option value="3.5">3.5+</option><option value="3">3.0+</option>
                            </select>
                        </div>
                        <div>
                            <label class="input-label" for="disc-sort">Sort by</label>
                            <select id="disc-sort" class="input">
                                <option value="distance">Distance</option>
                                <option value="rating">Rating</option>
                                <option value="price">Price</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <label class="flex min-h-[46px] items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                                <input id="disc-offline" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-brand-600"> Include offline providers
                            </label>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button id="disc-view-list" type="button" class="btn-primary !min-h-0 px-3 py-2 text-xs">List</button>
                        <button id="disc-view-swipe" type="button" class="btn-ghost !min-h-0 px-3 py-2 text-xs">Swipe</button>
                    </div>
                    <p id="disc-status" class="text-xs text-slate-500">Choose an area or use your location to see providers.</p>
                    <p class="text-[11px] text-slate-400">Price guide: many providers start around ZMW 20-30 / hour for standard work. Filter by rate type (per hour, per completed job, etc.) to compare fairly.</p>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card overflow-hidden">
                    <div id="provider-map" class="h-[340px] w-full sm:h-[420px]"></div>
                </div>
                <div class="card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Providers</h2>
                            <p id="disc-count" class="text-sm text-slate-500">0 providers</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button id="disc-refresh" type="button" class="btn-ghost text-sm">Refresh</button>
                        </div>
                    </div>
                    <div id="disc-empty" class="mt-4 hidden rounded-2xl border border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                        <p class="font-semibold text-slate-900 dark:text-white">No providers yet in this area</p>
                        <p class="mt-1 text-sm text-slate-500">Be the first to offer this service and get early customers.</p>
                        <div class="mt-4 flex flex-col justify-center gap-2 sm:flex-row">
                            <a href="/provider/register" class="btn-primary">Register as a provider</a>
                            <button type="button" id="disc-expand-radius" class="btn-ghost">Try larger radius</button>
                        </div>
                    </div>
                    <div id="disc-list" class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-2"></div>
                    <div id="disc-swipe" class="mt-4 hidden">
                        <p class="mb-2 text-xs text-slate-500">Showing active providers within your selected radius.</p>
                        <div id="swipe-stack" class="relative mx-auto h-[420px] max-w-md select-none touch-none"></div>
                        <div id="swipe-profile" class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-900/40 p-4 sm:items-center">
                            <div class="w-full max-w-lg rounded-3xl bg-white p-5 shadow-lifted dark:bg-slate-900">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p id="sp-name" class="text-lg font-extrabold text-slate-900 dark:text-white"></p>
                                        <p id="sp-headline" class="text-sm text-slate-500"></p>
                                    </div>
                                    <button type="button" id="sp-close" class="btn-ghost !min-h-0 px-3 py-2 text-sm">Close</button>
                                </div>
                                <div id="sp-body" class="mt-4 space-y-3 text-sm text-slate-700 dark:text-slate-200"></div>
                                <div class="mt-5 flex gap-2">
                                    <a id="sp-engage" href="#" class="btn-primary flex-1 text-center">Engage</a>
                                    <button type="button" id="sp-shortlist" class="btn-ghost flex-1">Add to shortlist</button>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center justify-center gap-3">
                            <button type="button" id="swipe-no" class="btn-ghost h-12 w-12 !min-h-0 !p-0 rounded-full text-lg" aria-label="Skip">?</button>
                            <button type="button" id="swipe-undo" class="btn-ghost !min-h-0 px-4 py-2 text-sm">Undo</button>
                            <button type="button" id="swipe-yes" class="btn-primary h-12 w-12 !min-h-0 !p-0 rounded-full text-lg" aria-label="Interested">?</button>
                        </div>
                        <p class="mt-2 text-center text-xs text-slate-500">Swipe right to shortlist, left to skip. Tap card for details. Arrow keys work too.</p>
                        <div id="swipe-end" class="mt-4 hidden rounded-2xl border border-dashed border-slate-300 p-5 text-center dark:border-slate-700">
                            <p class="font-semibold text-slate-900 dark:text-white">No more providers nearby</p>
                            <p class="mt-1 text-sm text-slate-500">Try a larger radius or switch back to map/list.</p>
                            <button type="button" id="swipe-larger-radius" class="btn-ghost mt-3">Use larger radius</button>
                        </div>
                        <div id="swipe-shortlist" class="mt-4 hidden">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Shortlist</p>
                            <div id="swipe-shortlist-list" class="mt-2 flex flex-wrap gap-2"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    (function(){
        const areas = @json($serviceAreas);
        const mapBounds = @json($mapBounds);
        const tileUrl = @json($mapTileUrl);
        const tileAttr = @json($mapTileAttribution);
        const $ = (id)=>document.getElementById(id);
        const state = {lat:null,lng:null,radius:10,maxRadius:30,areaId:null,pinMode:false,marker:null,areaCircle:null,providerMarkers:[],timer:null,lastLabel:''};
        window.FixMap.whenReady(function(){
        const map = window.FixMap.create('provider-map', {center:[-15.4167,28.2833],zoom:12,minZoom:11,maxBounds:mapBounds});
        if(!map){ $('disc-status').textContent = 'Map could not load. Please refresh.'; return; }

        function setStatus(msg, err){ const el=$('disc-status'); el.textContent=msg||''; el.className='text-xs '+(err?'text-red-600':'text-slate-500'); }
        function esc(s){ return String(s??'').replace(/[&<>"]/g,c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[c])); }
        function money(v){ return v===null||v===undefined||v===''?'':('ZMW '+Number(v).toFixed(0)); }
        function selectedArea(){ return areas.find(a=>String(a.id)===String(state.areaId)); }

        function loadNeighbourhoods(){
            const sel=$('disc-neighbourhood'); const area=selectedArea();
            sel.innerHTML='<option value="">Any neighbourhood</option>';
            (area?.neighbourhoods||[]).forEach(n=>{
                const o=document.createElement('option'); o.value=n.id; o.textContent=n.name; o.dataset.lat=n.lat; o.dataset.lng=n.lng; sel.appendChild(o);
            });
        }

        function setPoint(lat,lng,label,zoom){
            state.lat=Number(lat); state.lng=Number(lng); if(label) state.lastLabel=label;
            if(state.marker) map.removeLayer(state.marker);
            state.marker = window.L.circleMarker([state.lat,state.lng],{radius:8,color:'#287D1B',weight:2,fillColor:'#5FB84A',fillOpacity:0.9}).addTo(map).bindPopup(esc(label||'Selected location'));
            if(state.areaCircle) map.removeLayer(state.areaCircle);
            state.areaCircle = window.L.circle([state.lat,state.lng],{radius:state.radius*1000,color:'#287D1B',weight:1,fillColor:'#5FB84A',fillOpacity:0.08}).addTo(map);
            map.setView([state.lat,state.lng], zoom||13);
            fetchProviders();
        }

        function clearProviders(){
            state.providerMarkers.forEach(m=>map.removeLayer(m)); state.providerMarkers=[];
        }

        const rateLabels = {per_hour:'hour',per_job:'completed job',per_day:'day',per_week:'week',per_month:'month',per_quarter:'quarter',per_year:'year'};
        const workLabels = {piecework:'Once-off / piecework',part_time:'Part-time',full_time:'Full-time',freelance:'Freelance',contract:'Contract'};
        function providerPrice(p){
            if(p.rate_display) return esc(p.rate_display);
            return p.price_from!=null ? (money(p.price_from) + (p.price_to?(' - '+money(p.price_to)):'') + (p.pricing_unit?(' / '+esc(rateLabels[p.pricing_unit]||p.pricing_unit)):'') ) : 'Price on request';
        }
        function avatarHtml(p, cls){
            const img = p.photo || p.avatar;
            return img ? `<img src="${esc(img)}" alt="" class="${cls} object-cover bg-slate-100">` : `<div class="${cls} flex items-center justify-center bg-brand-50 text-sm font-bold text-brand-700">${esc((p.name||'P').slice(0,1))}</div>`;
        }
        function workTypeChips(p){
            return (p.work_types||[]).slice(0,3).map(w=>`<span class="chip !min-h-0 px-2 py-1 text-[10px] !bg-slate-100 !text-slate-700">${esc(workLabels[w]||w)}</span>`).join('');
        }
        function badgeHtml(p){
            if(!p.badge && !p.verified) return '';
            const b = p.badge || 'Verified';
            return `<span class="chip !min-h-0 px-2 py-1 text-[11px]">${esc(b)}</span>`;
        }
        function engageUrl(p){
            return `/app/engagements/new?provider_id=${encodeURIComponent(p.id)}&segment_id=${encodeURIComponent($('disc-segment').value||'')}&service_type_id=${encodeURIComponent($('disc-type').value||'')}&lat=${encodeURIComponent(state.lat||'')}&lng=${encodeURIComponent(state.lng||'')}&address=${encodeURIComponent(state.lastLabel||'')}`;
        }

        const swipe = {items:[],index:0,history:[],shortlist:[],mode:'list'};
        function loadShortlist(){
            try{
                const raw=JSON.parse(localStorage.getItem('fixcycle_shortlist')||'[]');
                swipe.shortlist=Array.isArray(raw)?raw.filter(p=>p&&p.id):[];
            }catch(e){ swipe.shortlist=[]; }
        }
        function persistShortlist(){
            try{ localStorage.setItem('fixcycle_shortlist', JSON.stringify(swipe.shortlist)); }catch(e){}
        }
        function shortlistProvider(p){
            if(!p||!p.id) return;
            if(!swipe.shortlist.find(x=>String(x.id)===String(p.id))){
                swipe.shortlist.push({id:p.id,name:p.name,headline:p.headline,photo:p.photo});
            }
            persistShortlist();
            renderShortlist();
        }
        function unshortlistProvider(p){
            swipe.shortlist=swipe.shortlist.filter(x=>String(x.id)!==String(p.id));
            persistShortlist();
            renderShortlist();
        }
        loadShortlist();
        function setView(mode){
            swipe.mode=mode;
            $('disc-list').classList.toggle('hidden', mode!=='list');
            $('disc-swipe').classList.toggle('hidden', mode!=='swipe');
            $('disc-view-list').className = (mode==='list'?'btn-primary':'btn-ghost')+' !min-h-0 px-3 py-2 text-xs';
            $('disc-view-swipe').className = (mode==='swipe'?'btn-primary':'btn-ghost')+' !min-h-0 px-3 py-2 text-xs';
            if(mode==='swipe') renderSwipe();
        }
        function renderShortlist(){
            const wrap=$('swipe-shortlist'); const list=$('swipe-shortlist-list'); list.innerHTML='';
            if(!swipe.shortlist.length){ wrap.classList.add('hidden'); return; }
            wrap.classList.remove('hidden');
            swipe.shortlist.forEach(p=>{
                const a=document.createElement('a');
                a.href=engageUrl(p);
                a.className='chip !min-h-0 px-3 py-1 text-xs';
                a.textContent = (p.name||'Provider') + ' ? Engage';
                list.appendChild(a);
            });
        }
        function currentSwipe(){ return swipe.items[swipe.index]; }
        function renderSwipe(){
            const stack=$('swipe-stack'); stack.innerHTML='';
            const remaining = swipe.items.slice(swipe.index, swipe.index+3).reverse();
            $('swipe-end').classList.toggle('hidden', !(swipe.items.length && swipe.index >= swipe.items.length));
            remaining.forEach((p,idx)=>{
                const top = (idx === remaining.length-1);
                const card=document.createElement('div');
                card.className='absolute inset-0 rounded-3xl border border-slate-200 bg-white p-5 shadow-lifted dark:border-slate-700 dark:bg-slate-900';
                card.style.transition='transform .2s ease, opacity .2s ease';
                card.style.transform=`translateY(${(remaining.length-1-idx)*8}px) scale(${1-(remaining.length-1-idx)*0.03})`;
                card.dataset.pid=p.id;
                const photo = p.photo ? `<img src="${esc(p.photo)}" alt="" class="h-16 w-16 rounded-2xl object-cover bg-slate-100">` : `<div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-700">${esc((p.name||'P').slice(0,1))}</div>`;
                card.innerHTML = `
                    <div class="flex items-start gap-4">
                        ${avatarHtml(p,'h-16 w-16 rounded-2xl')}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="truncate text-lg font-extrabold text-slate-900 dark:text-white">${esc(p.name||'Provider')}</p>
                                    <p class="text-sm text-slate-500">${esc(p.headline||'Service provider')}</p>
                                </div>
                                ${badgeHtml(p)}
                            </div>
                            <div class="mt-2 flex flex-wrap gap-2 text-xs text-slate-600 dark:text-slate-300">
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">? ${Number(p.rating||0).toFixed(1)} (${p.review_count||0})</span>
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">${p.distance_km!=null?esc(p.distance_km)+' km':'Nearby'}</span>
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">${p.jobs_completed||0} jobs</span>
                                ${p.reliability!=null?`<span class="chip !min-h-0 px-2 py-1 text-[11px]">${Math.round(p.reliability)}% reliable</span>`:''}
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">${providerPrice(p)}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5">${workTypeChips(p)}</div>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">${esc(p.bio || 'Trusted local provider. Request service to share job details and contact after engagement.')}</p>
                        <p class="mt-2 text-xs text-slate-500">${p.verified?'Verified provider ? ':''}${p.member_since?('Member since '+esc(p.member_since)+' ? '):''}${p.is_active_now?'Active now':'Offline'}</p>
                        <p class="mt-1 text-xs text-slate-500">Approximate location shown for privacy.</p>
                    </div>
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <a class="btn-primary text-sm" href="${engageUrl(p)}">Engage</a>
                        <a class="btn-ghost text-sm" href="/app/providers/${encodeURIComponent(p.id)}?lat=${encodeURIComponent(state.lat||'')}&lng=${encodeURIComponent(state.lng||'')}&address=${encodeURIComponent(state.lastLabel||'')}&segment_id=${encodeURIComponent($('disc-segment').value||'')}&service_type_id=${encodeURIComponent($('disc-type').value||'')}">Full profile</a>
                    </div>
                    <p class="mt-4 text-center text-xs text-slate-400">Tap for details ? swipe to decide</p>`;
                card.querySelector('[data-profile]')?.addEventListener('click',(e)=>{ e.stopPropagation(); openProfile(p); });
                
                if(top) attachSwipe(card,p);
                stack.appendChild(card);
            });
            renderShortlist();
        }
        function openProfile(p){
            const modal=$('swipe-profile');
            $('sp-name').textContent=p.name||'Provider';
            $('sp-headline').textContent=p.headline||'Service provider';
            $('sp-body').innerHTML = `
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="chip !min-h-0 px-2 py-1 text-[11px]">? ${Number(p.rating||0).toFixed(1)} (${p.review_count||0})</span>
                    <span class="chip !min-h-0 px-2 py-1 text-[11px]">${p.jobs_completed||0} jobs</span>
                    <span class="chip !min-h-0 px-2 py-1 text-[11px]">${p.distance_km!=null?esc(p.distance_km)+' km away':'Distance unavailable'}</span>
                    ${p.reliability!=null?`<span class="chip !min-h-0 px-2 py-1 text-[11px]">${Math.round(p.reliability)}% reliable</span>`:''}
                    ${p.badge?`<span class="chip !min-h-0 px-2 py-1 text-[11px]">${esc(p.badge)}</span>`:''}
                    <span class="chip !min-h-0 px-2 py-1 text-[11px] ${p.is_active_now?'':'!bg-slate-100 !text-slate-600'}">${p.is_active_now?'Active now':'Offline'}</span>
                </div>
                <p><span class="font-semibold">Price:</span> ${providerPrice(p)}</p>
                <div class="flex flex-wrap gap-1.5">${workTypeChips(p)}</div>
                <p><span class="font-semibold">About:</span> ${esc(p.bio || 'Trusted local provider.')}</p>
                <p><span class="font-semibold">Service area:</span> ${esc(state.lastLabel||'Selected area')} (approximate location shown for privacy)</p>
                <p class="text-xs text-slate-500">Contact details are shared after engagement (Part G).</p>`;
            $('sp-engage').href = engageUrl(p);
            const saved = !!swipe.shortlist.find(x=>String(x.id)===String(p.id));
            $('sp-shortlist').textContent = saved ? 'Remove from shortlist' : 'Add to shortlist';
            $('sp-shortlist').onclick = ()=>{
                if(saved) unshortlistProvider(p); else shortlistProvider(p);
                modal.classList.add('hidden'); modal.classList.remove('flex');
                setStatus((p.name||'Provider')+(saved?' removed from shortlist.':' added to shortlist.'));
            };
            modal.classList.remove('hidden'); modal.classList.add('flex');
        }
        function swipeDecision(dir){
            const p=currentSwipe(); if(!p) return;
            swipe.history.push({p,index:swipe.index,dir});
            if(dir==='right'){ shortlistProvider(p); }
            swipe.index++;
            renderSwipe();
            if(dir==='right'){ setStatus(`${p.name||'Provider'} added to shortlist.`); openProfile(p); }
        }
        function swipeUndo(){
            const last=swipe.history.pop(); if(!last) return;
            swipe.index = last.index;
            if(last.dir==='right') unshortlistProvider(last.p);
            renderSwipe();
        }
        function attachSwipe(card,p){
            let startX=0,startY=0,dx=0,dy=0,dragging=false,moved=false;
            const onDown=(e)=>{ if(e.target.closest('button,a')) return; dragging=true; moved=false; startX=e.clientX; startY=e.clientY; dx=0; dy=0; card.setPointerCapture?.(e.pointerId); card.style.transition='none'; };
            const onMove=(e)=>{ if(!dragging) return; dx=e.clientX-startX; dy=e.clientY-startY; if(Math.abs(dx)>6||Math.abs(dy)>6) moved=true; card.style.transform=`translate(${dx}px, ${dy}px) rotate(${dx*0.06}deg)`; card.style.opacity=String(Math.max(0.55, 1-Math.abs(dx)/400)); };
            const onUp=()=>{ if(!dragging) return; dragging=false; card.style.transition='transform .2s ease, opacity .2s ease'; if(Math.abs(dx)>90 && Math.abs(dx)>Math.abs(dy)){ const dir=dx>0?'right':'left'; card.style.transform=`translate(${dx>0?500:-500}px, ${dy}px) rotate(${dx*0.08}deg)`; card.style.opacity='0'; setTimeout(()=>swipeDecision(dir),140); } else { card.style.transform=''; card.style.opacity='1'; if(!moved) openProfile(p); } };
            card.addEventListener('pointerdown',onDown); card.addEventListener('pointermove',onMove); card.addEventListener('pointerup',onUp); card.addEventListener('pointercancel',onUp);
        }

        function renderProviders(items,message){
            const list=$('disc-list'); const empty=$('disc-empty'); const count=$('disc-count');
            list.innerHTML=''; clearProviders();
            count.textContent = items.length + (items.length===1?' provider':' providers');
            if(message){ setStatus(message,true); }
            swipe.items = (items || []).filter(p=>p.is_active_now); if(swipe.index>swipe.items.length) swipe.index=0;
            renderSwipe();
            if(!items.length){ empty.classList.remove('hidden'); return; }
            empty.classList.add('hidden');
            const lowest = items.filter(p=>p.price_from!=null).sort((a,b)=>a.price_from-b.price_from)[0];
            if(lowest){
                const label = lowest.rate_display || (money(lowest.price_from)+' / '+esc(rateLabels[lowest.pricing_unit]||lowest.pricing_unit||'job'));
                $('disc-count').textContent = items.length + (items.length===1?' provider':' providers') + ' · Lowest shown: ' + label;
            }
            items.forEach(p=>{
                const color = p.marker_color || (p.is_active_now ? '#287D1B' : '#64748b');
                if(p.lat && p.lng){
                    const initials = (p.name||'P').split(/\s+/).map(s=>s[0]||'').join('').slice(0,2).toUpperCase() || 'P';
                    const icon = window.L.divIcon({className:'fc-provider-pin',html:`<div style="width:30px;height:30px;border-radius:50%;background:${esc(color)};border:3px solid #ffffff;box-shadow:0 2px 6px rgba(0,0,0,.3);color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;">${esc(initials)}</div>`,iconSize:[30,30],iconAnchor:[15,15]});
                    const m = window.L.marker([p.lat,p.lng],{icon:icon})
                        .addTo(map).bindPopup(`<strong>${esc(p.name||'Provider')}</strong><br>${esc(p.rate_display||p.headline||'Service provider')}<br>${p.distance_km!=null?esc(p.distance_km)+' km':''}`);
                    state.providerMarkers.push(m);
                }
                const card=document.createElement('div');
                card.className='rounded-2xl border border-slate-200 p-4 dark:border-slate-700';
                card.innerHTML = `
                    <div class="flex items-start gap-3">
                        ${avatarHtml(p,'h-11 w-11 shrink-0 rounded-full')}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="truncate font-semibold text-slate-900 dark:text-white">${esc(p.name||'Provider')}</p>
                                    <p class="text-xs text-slate-500">${esc(p.headline||'Service provider')}</p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <span class="chip !min-h-0 px-2 py-1 text-[11px] ${p.is_active_now?'':'!bg-slate-100 !text-slate-600'}">${p.is_active_now?'Active now':'Offline'}</span>
                                    ${badgeHtml(p)}
                                </div>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                                <span>? ${Number(p.rating||0).toFixed(1)} (${p.review_count||0})</span>
                                <span>${p.distance_km!=null?esc(p.distance_km)+' km away':'Distance unavailable'}</span>
                                <span>${p.jobs_completed||0} jobs</span>
                                ${p.reliability!=null?`<span>${Math.round(p.reliability)}% reliable</span>`:''}
                            </div>
                            <p class="mt-2 text-sm font-semibold text-slate-900 dark:text-white">${providerPrice(p)}</p>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">${workTypeChips(p)}</div>
                            <p class="mt-1 text-xs text-slate-500">${p.location_blurred?'Approximate location shown for privacy.':'Approximate service location.'}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a class="btn-primary !min-h-0 px-3 py-2 text-xs" href="/app/engagements/new?provider_id=${encodeURIComponent(p.id)}&segment_id=${encodeURIComponent($('disc-segment').value||'')}&service_type_id=${encodeURIComponent($('disc-type').value||'')}&lat=${encodeURIComponent(state.lat||'')}&lng=${encodeURIComponent(state.lng||'')}&address=${encodeURIComponent(state.lastLabel||'')}">Request service</a>
                                <a class="btn-ghost !min-h-0 px-3 py-2 text-xs" href="/app/providers/${encodeURIComponent(p.id)}?lat=${encodeURIComponent(state.lat||'')}&lng=${encodeURIComponent(state.lng||'')}&address=${encodeURIComponent(state.lastLabel||'')}&segment_id=${encodeURIComponent($('disc-segment').value||'')}&service_type_id=${encodeURIComponent($('disc-type').value||'')}">View profile</a>
                                <button type="button" class="btn-ghost !min-h-0 px-3 py-2 text-xs" data-shortlist="${p.id}">Shortlist</button>
                                <button type="button" class="btn-ghost !min-h-0 px-3 py-2 text-xs" data-focus="${p.id}">Show on map</button>
                            </div>
                        </div>
                    </div>`;
                card.querySelector('[data-focus]')?.addEventListener('click',()=>{ if(p.lat&&p.lng) map.setView([p.lat,p.lng],15); });
                list.appendChild(card);
            });
        }

        async function fetchProviders(){
            if(state.lat==null||state.lng==null){ setStatus('Choose an area, search, or use your location.'); renderProviders([],null); return; }
            setStatus('Loading providers?');
            const params = new URLSearchParams({
                lat:state.lat,lng:state.lng,radius_km:state.radius,
                service_type_id:$('disc-type').value,segment_id:$('disc-segment').value,
                min_rating:$('disc-min-rating').value,max_price:$('disc-max-price').value,
                rate_type:$('disc-rate-type').value,work_type:$('disc-work-type').value,
                sort:$('disc-sort').value,include_offline:$('disc-offline').checked?'1':'0'
            });
            try{
                const res = await fetch('/app/discover/providers?'+params.toString(),{headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
                const json = await res.json();
                if(res.status===429){ setStatus(json.message||'Too many map searches. Please wait.',true); return; }
                renderProviders((json.data)||[], json.message||null);
                if(!json.message) setStatus('Showing providers near '+(state.lastLabel||'selected location')+'. Updates every 25 seconds.');
            }catch(e){ setStatus('Could not load providers. Please try again.',true); }
        }

        let searchTimer=null;
        async function geocode(q){
            q=(q||'').trim(); if(q.length<2){ $('disc-results').classList.add('hidden'); return; }
            const res = await fetch('/app/discover/geocode?q='+encodeURIComponent(q),{headers:{'Accept':'application/json'}});
            const json = await res.json();
            const box=$('disc-results'); box.innerHTML='';
            (json.data||[]).forEach(r=>{
                const li=document.createElement('li'); li.className='border-b border-slate-100 last:border-b-0 dark:border-slate-800';
                const b=document.createElement('button'); b.type='button'; b.className='w-full px-4 py-3 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-800'; b.textContent=r.label;
                b.onclick=()=>{ box.classList.add('hidden'); state.lastLabel=r.label; maybeSetAreaFromPoint(r.lat,r.lng); setPoint(r.lat,r.lng,r.label,14); };
                li.appendChild(b); box.appendChild(li);
            });
            box.classList.toggle('hidden', !(json.data||[]).length);
        }

        function maybeSetAreaFromPoint(lat,lng){
            // pick nearest area center as a UX hint; backend still enforces real area bounds.
            let best=null,bestD=1e9; areas.forEach(a=>{ const d=Math.hypot((a.center_lat-lat),(a.center_lng-lng)); if(d<bestD){bestD=d; best=a;} });
            if(best){ state.areaId=best.id; $('disc-area').value=String(best.id); state.radius=Number(best.default_radius_km||10); state.maxRadius=Number(best.max_radius_km||30); loadNeighbourhoods(); $('disc-area-msg').textContent='Area: '+best.name+'. You can adjust by searching or dropping a pin.'; }
        }

        $('disc-search').addEventListener('input', (e)=>{ clearTimeout(searchTimer); searchTimer=setTimeout(()=>geocode(e.target.value), 450); });
        $('disc-search-btn').addEventListener('click', ()=>geocode($('disc-search').value));
        $('disc-use-location').addEventListener('click', ()=>{
            if(!navigator.geolocation){ setStatus('Geolocation is not available in this browser.',true); return; }
            setStatus('Getting your location?');
            navigator.geolocation.getCurrentPosition(async (pos)=>{
                const lat=pos.coords.latitude,lng=pos.coords.longitude;
                try{ const r=await fetch(`/app/discover/reverse?lat=${lat}&lng=${lng}`,{headers:{'Accept':'application/json'}}); const j=await r.json(); state.lastLabel=j.data?.label||'Your location'; }catch(e){ state.lastLabel='Your location'; }
                maybeSetAreaFromPoint(lat,lng); setPoint(lat,lng,state.lastLabel,14);
            }, ()=>setStatus('Location permission was denied. Search an area or drop a pin.',true), {enableHighAccuracy:true,timeout:10000});
        });
        $('disc-pin-mode').addEventListener('click', ()=>{ state.pinMode=!state.pinMode; $('disc-pin-mode').classList.toggle('brand-soft', state.pinMode); setStatus(state.pinMode?'Tap the map to drop a pin.':'Pin mode off.'); });
        map.on('click', async (e)=>{ if(!state.pinMode) return; state.pinMode=false; $('disc-pin-mode').classList.remove('brand-soft'); const {lat,lng}=e.latlng; try{ const r=await fetch(`/app/discover/reverse?lat=${lat}&lng=${lng}`,{headers:{'Accept':'application/json'}}); const j=await r.json(); state.lastLabel=j.data?.label||'Dropped pin'; }catch(err){ state.lastLabel='Dropped pin'; } maybeSetAreaFromPoint(lat,lng); setPoint(lat,lng,state.lastLabel,map.getZoom()); });
        $('disc-area').addEventListener('change',(e)=>{
            const opt=e.target.selectedOptions[0]; state.areaId=e.target.value||null;
            if(opt && opt.dataset.lat){ state.radius=Number(opt.dataset.radius||10); state.maxRadius=Number(opt.dataset.max||30); loadNeighbourhoods(); $('disc-area-msg').textContent='Showing providers around '+opt.textContent+'.'; setPoint(opt.dataset.lat,opt.dataset.lng,opt.textContent,12); }
            else { loadNeighbourhoods(); }
        });
        $('disc-neighbourhood').addEventListener('change',(e)=>{ const opt=e.target.selectedOptions[0]; if(opt && opt.dataset.lat){ state.lastLabel=opt.textContent; setPoint(opt.dataset.lat,opt.dataset.lng,opt.textContent,14);} });
        ['disc-segment','disc-type','disc-max-price','disc-min-rating','disc-rate-type','disc-work-type','disc-sort','disc-offline'].forEach(id=>$(id).addEventListener('change', fetchProviders));
        $('disc-segment').addEventListener('change', ()=>{
            const seg=$('disc-segment').value; const type=$('disc-type');
            Array.from(type.options).forEach((o,i)=>{ if(i===0) return; const ok=!seg || String(o.dataset.segment)===String(seg); o.hidden=!ok; if(!ok && o.selected) type.value=''; });
        });
        $('disc-refresh').addEventListener('click', fetchProviders);
        $('disc-view-list').addEventListener('click', ()=>setView('list'));
        $('disc-view-swipe').addEventListener('click', ()=>setView('swipe'));
        $('swipe-no').addEventListener('click', ()=>swipeDecision('left'));
        $('swipe-yes').addEventListener('click', ()=>swipeDecision('right'));
        $('swipe-undo').addEventListener('click', swipeUndo);
        $('disc-list').addEventListener('click', (e)=>{
            const btn=e.target.closest('[data-shortlist]'); if(!btn) return;
            const p=swipe.items.find(x=>String(x.id)===String(btn.dataset.shortlist));
            if(!p) return;
            shortlistProvider(p);
            setStatus(`${p.name||'Provider'} added to shortlist.`);
        });
        $('disc-expand-radius').addEventListener('click', ()=>{ state.radius=Math.min((state.radius||10)+10,state.maxRadius||30); if(state.lat&&state.lng&&state.areaCircle){ map.removeLayer(state.areaCircle); state.areaCircle=window.L.circle([state.lat,state.lng],{radius:state.radius*1000,color:'#287D1B',weight:1,fillColor:'#5FB84A',fillOpacity:0.08}).addTo(map);} fetchProviders(); });
        $('swipe-larger-radius').addEventListener('click', ()=>{ state.radius=Math.min((state.radius||10)+10,state.maxRadius||30); fetchProviders(); });
        $('sp-close').addEventListener('click', ()=>{ $('swipe-profile').classList.add('hidden'); $('swipe-profile').classList.remove('flex'); });
        $('swipe-profile').addEventListener('click', (e)=>{ if(e.target && e.target.id==='swipe-profile'){ $('swipe-profile').classList.add('hidden'); $('swipe-profile').classList.remove('flex'); } });
        document.addEventListener('keydown', (e)=>{ if(swipe.mode!=='swipe') return; if(e.key==='ArrowLeft') swipeDecision('left'); if(e.key==='ArrowRight') swipeDecision('right'); if(e.key==='ArrowUp') swipeDecision('right'); });

        const params = new URLSearchParams(location.search);
        if(params.get('lat') && params.get('lng')){ state.lastLabel=params.get('address')||'Selected location'; maybeSetAreaFromPoint(parseFloat(params.get('lat')),parseFloat(params.get('lng'))); setPoint(parseFloat(params.get('lat')),parseFloat(params.get('lng')), state.lastLabel, 14); }
        else if(areas[0]){ $('disc-area').value=String(areas[0].id); state.areaId=areas[0].id; state.radius=Number(areas[0].default_radius_km||10); state.maxRadius=Number(areas[0].max_radius_km||30); loadNeighbourhoods(); setPoint(areas[0].center_lat, areas[0].center_lng, areas[0].name, 12); $('disc-area-msg').textContent='Default area: '+areas[0].name+'. Move the pin for exact location.'; }
        state.timer = setInterval(fetchProviders, 25000);
        document.addEventListener('visibilitychange', ()=>{ if(document.hidden){ clearInterval(state.timer); } else { fetchProviders(); state.timer=setInterval(fetchProviders,25000); } });
        });
    })();
    </script>
@endcomponent
