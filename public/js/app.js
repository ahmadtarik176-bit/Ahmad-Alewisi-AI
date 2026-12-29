(()=>{
 const $=s=>document.querySelector(s), $$=s=>document.querySelectorAll(s);
 const csrf=()=>$('meta[name="csrf-token"]').content;
 if(localStorage.getItem('theme')==='dark')document.body.classList.add('dark');
 $('.theme-toggle')?.addEventListener('click',()=>{document.body.classList.toggle('dark');localStorage.setItem('theme',document.body.classList.contains('dark')?'dark':'light')});
 const esc=s=>s.replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const prose=s=>s.split(/(`[^`\n]+`)/g).map(part=>{
   if(part.startsWith('`')&&part.endsWith('`')&&part.length>2)return '<code>'+esc(part.slice(1,-1))+'</code>';
   return esc(part).replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>').replace(/\*([^*]+)\*/g,'<em>$1</em>');
 }).join('');
 const format=s=>{
   const fences=/^`{3}([\w+-]*)[ \t]*\r?\n([\s\S]*?)^`{3}[ \t]*(?=\r?$)/gm;
   let html='',end=0,match;
   while((match=fences.exec(s))!==null){
     html+=prose(s.slice(end,match.index));
     const code=match[2].replace(/\r?\n$/,'');
     html+='<div class="code-block" dir="ltr"><div class="code-toolbar"><button type="button" class="copy-btn code-copy">▢ Copy code</button></div><pre><code>'+esc(code)+'</code></pre></div>';
     end=fences.lastIndex;
   }
   return html+prose(s.slice(end));
 };
 const scroll=()=>{const m=$('#messages');if(m)m.scrollTop=m.scrollHeight};
 const originals=new WeakMap(),copyTimers=new WeakMap();
 const copyIcon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h2"/></svg>';
 const checkIcon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>';
 const copyLabel=(button,label,success=false)=>{
   button.type='button';button.innerHTML=(success?checkIcon:copyIcon)+'<span aria-live="polite"></span>';
   button.querySelector('span').textContent=label;button.classList.toggle('copied',success);
 };
 const copyText=async(button,text,label)=>{
   try{
     if(navigator.clipboard?.writeText)await navigator.clipboard.writeText(text);
     else throw Error('Clipboard unavailable');
   }catch{
     const field=document.createElement('textarea');field.value=text;field.className='clipboard-fallback';document.body.append(field);field.select();
     const ok=document.execCommand('copy');field.remove();button.focus();
     if(!ok){copyLabel(button,'Copy failed');return}
   }
   clearTimeout(copyTimers.get(button));copyLabel(button,'Copied',true);
   copyTimers.set(button,setTimeout(()=>copyLabel(button,label),2000));
 };
 const setText=(el,s)=>{originals.set(el,s);el.innerHTML=format(s);el.querySelectorAll('.code-copy').forEach(b=>copyLabel(b,'Copy code'));el.dir=/[\u0600-\u06FF]/.test(s)?'rtl':'ltr';el.style.textAlign=el.dir==='rtl'?'right':'left'};
 const copy=(button,content)=>{copyLabel(button,'Copy');button.addEventListener('click',()=>copyText(button,content(),'Copy'))};
 $$('[data-content]').forEach(el=>setText(el,el.textContent));
 $$('[data-copy]').forEach(b=>copy(b,()=>originals.get(b.closest('.message-content').querySelector('[data-content]'))||''));
 document.addEventListener('click',e=>{
   const button=e.target.closest('.code-copy');if(!button)return;
   const code=button.closest('.code-block')?.querySelector('pre code');if(!code)return;
   copyText(button,code.textContent,'Copy code');
 });
 const addSources=(container,data)=>{
   container.querySelector('.grounding-details')?.remove();
   if(!data || (!data.sources?.length && !data.search_html))return;
   const details=document.createElement('div');details.className='grounding-details';
   if(data.sources?.length){
     const label=document.createElement('div');label.textContent='Sources';details.append(label);
     const list=document.createElement('ul');
     for(const source of data.sources){
       try{const url=new URL(source.url);if(url.protocol!=='https:')continue;
         const li=document.createElement('li'),a=document.createElement('a');a.href=url.href;a.textContent=source.title||url.hostname;a.target='_blank';a.rel='noopener noreferrer';li.append(a);list.append(li);
       }catch{}
     }
     details.append(list);
   }
   // Google supplies this Search Suggestions markup with the API response.
   if(data.search_html){const widget=document.createElement('div');widget.className='search-suggestions';widget.innerHTML=data.search_html;details.append(widget)}
   container.append(details);
 };
 const updateAnswer=(container,data)=>{
   container.replaceChildren();
   const content=document.createElement('div');content.className='message-text';content.dataset.content='';setText(content,data.content);container.append(content);
   const button=document.createElement('button');button.className='copy-btn';button.dataset.copy='';button.textContent='▢ Copy';copy(button,()=>data.content);container.append(button);
   addSources(container,data);
 };
 const row=(role,content,data)=>{const el=document.createElement('div');el.className='message-row '+(role==='user'?'user-row':'ai-row');el.innerHTML=`<div class="message-avatar">${role==='user'?'You':''}</div><div class="message-content"><div class="message-label">${role==='user'?'YOU':'AHMAD ALEWISI AI'}</div><div class="message-text" data-content></div></div>`;if(role==='assistant'){const avatar=el.querySelector('.message-avatar'),img=document.createElement('img');avatar.classList.add('assistant-avatar');img.className='assistant-avatar-image';img.src=$('.chat-shell').dataset.assistantAvatar;img.alt='';avatar.append(img)}setText(el.querySelector('[data-content]'),content);
   if(role==='assistant'){const container=el.querySelector('.message-content');const b=document.createElement('button');b.className='copy-btn';b.dataset.copy='';b.textContent='▢ Copy';copy(b,()=>content);container.append(b);addSources(container,data)}
   return el};
 const form=$('#chat-form'),input=$('#chat-input');
 const picker=$('#attachment-input'),list=$('#attachment-list'),attachmentError=$('#attachment-error');
 let attachments=[];
 const showAttachmentError=message=>{if(!attachmentError)return;attachmentError.textContent=message;attachmentError.hidden=!message};
 const renderAttachments=()=>{if(!list)return;list.replaceChildren();attachments.forEach((file,index)=>{
   const chip=document.createElement('button');chip.type='button';chip.textContent=file.name+' ×';chip.setAttribute('aria-label','Remove '+file.name);
   chip.addEventListener('click',()=>{attachments.splice(index,1);renderAttachments();showAttachmentError('')});list.append(chip);
 })};
 $('#attach-button')?.addEventListener('click',()=>picker.click());
 picker?.addEventListener('change',()=>{
   const next=[...attachments,...picker.files];picker.value='';
   if(next.some(f=>!(/\.(jpe?g|png|webp|pdf|txt)$/i.test(f.name))||f.size>5*1024*1024)||next.length>3||next.reduce((n,f)=>n+f.size,0)>10*1024*1024){
     showAttachmentError('Choose up to 3 JPG, PNG, WebP, PDF or TXT files, 5 MB each and 10 MB total.');return;
   }
   attachments=next;showAttachmentError('');renderAttachments();
 });
 const showSentAttachments=(element,files)=>{if(!files.length)return;const box=document.createElement('div');box.className='message-attachments';
   files.forEach(file=>{const chip=document.createElement('span');chip.textContent=file.name;box.append(chip)});element.querySelector('.message-content').append(box);
 };
 $$('.suggestions button').forEach(b=>b.addEventListener('click',()=>{input.value=b.textContent;input.focus()}));
 input?.addEventListener('input',()=>{input.style.height='auto';input.style.height=Math.min(input.scrollHeight,190)+'px'});
 input?.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit()}});
 form?.addEventListener('submit',async e=>{
   e.preventDefault();const text=input.value.trim();if((!text&&!attachments.length)||form.dataset.busy)return;
   const sentFiles=[...attachments];form.dataset.busy='1';const messages=$('#messages'),typing=$('#typing');const userRow=row('user',text);showSentAttachments(userRow,sentFiles);messages.append(userRow);input.value='';input.style.height='auto';typing.classList.remove('hidden');scroll();
   const fd=new FormData();fd.append('message',text);if(form.dataset.conversation)fd.append('conversation_id',form.dataset.conversation);
   sentFiles.forEach(file=>fd.append('attachments[]',file,file.name));
   try{const res=await fetch(form.dataset.endpoint,{method:'POST',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json'},body:fd});let data={};try{data=await res.json()}catch{}if(!res.ok)throw new Error(data.error||data.message||`Request failed (HTTP ${res.status})`);
     attachments=[];renderAttachments();showAttachmentError('');
     form.dataset.conversation=data.conversation_id;if(!new URL(location.href).searchParams.has('c'))history.replaceState({},'',`/chat?c=${data.conversation_id}`);messages.append(row('assistant',data.content,data));const h=$('.chat-top h1');if(h&&h.textContent==='What can I help you with?')h.textContent=data.title||'Conversation';
   }catch(err){messages.append(row('assistant',err.message));}finally{delete form.dataset.busy;typing.classList.add('hidden');scroll();input.focus()}
 });
 $('[data-rename]')?.addEventListener('click',async e=>{const title=prompt('Conversation name?',$('.chat-top h1').textContent);if(!title)return;const fd=new FormData();fd.append('title',title);fd.append('_token',csrf());try{const r=await fetch(e.currentTarget.dataset.url,{method:'POST',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json'},body:fd});if(!r.ok)throw Error();$('.chat-top h1').textContent=title;}catch{alert('Could not rename this conversation.')}});
 const refresh=async(button,container)=>{
   const typing=$('#typing');button.disabled=true;typing?.classList.remove('hidden');
   try{const r=await fetch(button.dataset.url,{method:'POST',headers:{'X-CSRF-TOKEN':csrf(),'Accept':'application/json'}});const d=await r.json();if(!r.ok)throw Error(d.error||'Could not refresh response.');updateAnswer(container,d);scroll()}
   catch(err){alert(err.message||'Could not refresh response.')}finally{typing?.classList.add('hidden');button.disabled=false}
 };
 $$('[data-refresh-sources]').forEach(b=>b.addEventListener('click',()=>refresh(b,b.closest('.message-content'))));
 $('[data-regenerate]')?.addEventListener('click',e=>{const b=e.currentTarget,rows=$$('.ai-row .message-content');if(rows.length)refresh(b,rows[rows.length-1])});
 scroll();
})();
