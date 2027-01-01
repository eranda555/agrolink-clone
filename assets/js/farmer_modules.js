const find = s => document.querySelector(s);
const root = find(".farm-module");
const {section,mode,list,owner,save,id,version} = root.dataset;
const note = find("#farm-note");
const editor = find("#farm-editor");
const modal = find("#farm-confirm");
const notices = find("#farm-notices");
find("#farm-alerts").replaceChildren(notices.content);
if (+notices.dataset.unread) find("#unread").textContent = " ("+notices.dataset.unread+")";

function node(tag,text,cls) {
  const el = document.createElement(tag);
  if (text!=null) el.textContent = text;
  if (cls) el.className = cls;
  return el;
}
function link(text,url) {
  const a=node("a",text);
  a.href=url;
  return a;
}
function button(text,fn,cls) {
  const b=node("button",text,cls);
  b.type="button";
  b.onclick=fn;
  return b;
}
function message(text,error=false) {
  note.setAttribute("role",error?"alert":"status");
  note.replaceChildren(text);
  note.hidden=false;
  note.focus({preventScroll:true});
  note.scrollIntoView({block:"nearest"});
}
const parentProposal=section==="offer" ? new URL(find(".return-list").href).searchParams.get("id") : id;
const storage="farm:"+owner+":"+list+(list==="farmer_funding_offers.php"?":"+parentProposal:"");
const total=find("#offer-total");
if (total) {
  const calculate=()=>{
    const quantity=editor.elements.offered_quantity.valueAsNumber;
    const unitPrice=editor.elements.offered_price.valueAsNumber;
    total.textContent="Offer total · "+price(quantity>0 && unitPrice>0?quantity*unitPrice:0);
  };
  editor.addEventListener("input",calculate);
  calculate();
}
if (["procurement","offer","agreement","funding"].includes(section) && mode==="detail") {
  let checking=false;
  async function refreshDecision() {
    if (checking || document.hidden || busy || modal.open) return;
    checking=true;
    try {
      const response=await fetch(location.href,{cache:"no-store"});
      if ([403,404].includes(response.status) || response.redirected) return location.reload();
      if (!response.ok) throw Error();
      const latest=new DOMParser().parseFromString(await response.text(),"text/html").querySelector(".farm-module");
      if (latest && latest.dataset.version!==version && !busy) location.reload();
    } catch {
      message("Could not check the latest decision. ",true);
      note.append(button("Retry",refreshDecision));
    } finally { checking=false; }
  }
  window.addEventListener("pageshow",e=>{if(e.persisted) refreshDecision();});
  document.addEventListener("visibilitychange",refreshDecision);
  window.addEventListener("focus",refreshDecision);
}
function previous() {
  try { return JSON.parse(sessionStorage.getItem(storage)); } catch { return null; }
}
const saved=previous();
if (find("#offers-back") && new URLSearchParams(saved?.query).get("tab")==="offers") find("#offers-back").search=saved.query;
for (const a of root.querySelectorAll(".return-list")) if (saved) a.search=saved.query;

function price(n) { return n==null?"—":"LKR "+Number(n).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2}); }
function pill(value) {
  const waiting=["pending","pending_review","estimate","awaiting_acceptance"].includes(value);
  return node("span",(waiting?"◷ ":"● ")+value[0].toUpperCase()+value.slice(1).replaceAll("_"," "),"state"+(waiting?" pending":""));
}
function stack(...values) {
  const box=node("div",null,"cell-stack");
  for (const v of values) if (v!=null && v!=="") box.append(v instanceof Node?v:node("span",v));
  return box;
}
const headings={
  farms:["Farm","Area","Active products","Harvests","Active plans","Actions"],
  products:["Product","Farm","Price","Stock","Status","Actions"],
  harvests:["Crop","Farm","Expected date","Est. quantity","Indicative price","Status","Actions"],
  orders:["Order","Buyer","Farm & items","Total","Status","Actions"],
  procurement:["Crop","Quantity","Preferred price","District","Required date","Status","Actions"],
  plans:["Plan","Farm","Planting → Harvest","Yield & area","Stage","Actions"],
  funding:["Linked plan","Purpose","Target","Offers","Review status","Actions"],
  offers:["Investor","Offered","Arrangement","Date","Status","Actions"],
  agreements:["Project","Investor","Recorded","Acceptance","Status","Actions"]
};
const filters=find("#farm-filters");
const offers=section==="procurement" && new URLSearchParams(location.search).get("tab")==="offers";
if (offers) headings.procurement[1]="Your offer";
function cells(r) {
  const farm=stack(r.farm_name,r.district);
  const view=(text,path)=>link(text+" →",path+".php?id="+r.id);
  const decide=(text,action)=>button(text,e=>confirmAction(e.currentTarget,action,r.id,r.version),"danger-text");
  switch (section) {
    case "farms":return [farm,r.land_area+" "+r.land_area_unit,r.products,r.harvests,r.plans,stack(view("View farm","farmer_farm_detail"),view("Edit","farm_form"))];
    case "products":{
      const img=node("img");
      img.src=r.image_path;
      img.alt="";
      return [stack(img,r.product_name),farm,price(r.price)+"/"+r.unit,Number(r.available_quantity)+" "+r.unit,
        stack(pill(r.status),r.approval_status!=="approved"?"Approval: "+r.approval_status:null),
        stack(view("Edit","product_form"),r.status!=="inactive"?decide("Mark unavailable","archive"):null)];
    }
    case "harvests":return [stack(r.crop_name,pill("estimate")),farm,r.expected_harvest_date,Number(r.estimated_quantity)+" "+r.quantity_unit+" est.",
      r.indicative_price==null?"—":price(r.indicative_price)+"/"+r.quantity_unit+" est.",pill(r.status),
      stack(view("View harvest","farmer_harvest_detail"),r.status==="rejected"?"Read only":view("Edit","harvest_form"),["pending","published"].includes(r.status)?decide("Withdraw","withdraw"):null)];
    case "orders":return [stack("#"+r.order_number,r.created_at),r.buyer,r.items,price(r.total_amount),pill(r.status),view("View order","farmer_order_detail")];
    case "procurement":return [offers?stack(r.crop_name,"Submitted "+r.submitted_at):r.crop_name,offers?stack(Number(r.offered_quantity)+" "+r.quantity_unit,price(r.offered_price)+"/"+r.quantity_unit):
      Number(r.required_quantity)+" "+r.quantity_unit,r.preferred_min_price==null?(r.preferred_max_price==null?"Not specified":"Up to "+price(r.preferred_max_price)):(r.preferred_max_price==null?"From "+price(r.preferred_min_price):price(r.preferred_min_price)+" – "+price(r.preferred_max_price)),r.district||"—",r.required_date,
      stack(pill(r.status),offers?pill(r.offer_status):r.offer_status==="pending"?pill("offer submitted"):null),
      view(offers?"View offer":"View request","farmer_request_detail")];
    case "plans":return [r.crop_name,farm,stack(r.planting_date,r.expected_harvest_date),stack(Number(r.expected_yield)+" "+r.yield_unit,
      r.land_area+" "+r.land_area_unit),pill(r.status),view("View plan","cultivation_plan_detail")];
    case "funding":return [stack(link(r.crop_name+" #"+r.plan_id,"cultivation_plan_detail.php?id="+r.plan_id),r.farm_name),
      stack(r.funding_purpose,node("small",r.expected_duration_months+" months")),price(r.requested_amount),r.interests,pill(r.status),view("View proposal","funding_proposal_detail")];
    case "offers":return [r.full_name,price(r.offered_amount),r.proposed_arrangement.replaceAll("_"," "),r.submitted_at,pill(r.status),view("View offer","farmer_funding_offer_detail")];
    case "agreements":return [r.crop_name,r.full_name,price(r.agreed_amount),
      stack("Farmer · "+(r.farmer_accepted_at?"Accepted":"Pending"),"Investor · "+(r.investor_accepted_at?"Accepted":"Pending")),
      pill(r.status.startsWith("awaiting_")?"awaiting_acceptance":r.status),view("View agreement","farmer_funding_agreement_detail")];
  }
}
function table(items) {
  const el=node("table");
  const header=el.createTHead().insertRow();
  headings[section].forEach(text=>header.append(node("th",text)));
  const body=el.createTBody();
  for (const item of items) {
    const row=body.insertRow();
    cells(item).forEach((value,i)=>{
      const cell=row.insertCell();
      cell.dataset.label=headings[section][i];
      cell.append(value??"—");
    });
  }
  return el;
}

let refreshList;
if (filters) {
  const results=find("#farm-results"), pages=find("#pages"), chips=find("#chips");
  const fields=[...filters.querySelectorAll("select,input")];
  const params=new URLSearchParams(location.search);
  let page=Number(params.get("page"))||1, request, timer;
  let restore=saved?.query===location.search?saved.y:0;
  for (const field of fields) {
    field.value=params.get(field.name)||"";
    if (field.selectedIndex===-1) field.selectedIndex=0;
    field.dispatchEvent(new Event("sync"));
  }
  function remember() {
    try {sessionStorage.setItem(storage,JSON.stringify({query:location.search,y:scrollY}));} catch {}
  }
  function schedule(delay=0) {
    request?.abort();
    clearTimeout(timer);
    restore=0;
    page=1;
    timer=setTimeout(load,delay);
  }
  filters.oninput=e=>{if(e.target.name==="q") schedule(220);};
  filters.onchange=e=>{if(e.target.tagName==="SELECT") schedule();};
  filters.onsubmit=e=>{e.preventDefault();schedule();};
  filters.onreset=e=>{
    e.preventDefault();
    fields.forEach(f=>{f.value="";f.dispatchEvent(new Event("sync"));});
    schedule();
  };
  async function load(jump=false) {
    request?.abort();
    request=new AbortController();
    const {signal}=request;
    const query=new URLSearchParams();
    if (section==="offers") query.set("id",id);
    if (offers) query.set("tab","offers");
    chips.replaceChildren();
    for (const field of fields) {
      if (!field.value) continue;
      query.set(field.name,field.value);
      chips.append(button((field.selectedOptions?.[0].text||field.value)+" ×",()=>{
        field.value="";
        field.dispatchEvent(new Event("sync"));
        schedule();
      },"state"));
    }
    query.set("page",page);
    results.classList.add("busy");
    results.inert=true;
    pages.inert=true;
    results.setAttribute("aria-busy","true");
    try {
      const res=await fetch("api/get_"+list+"?"+query,{signal});
      if (!res.ok) throw Error();
      const data=await res.json();
      if (signal.aborted) return;
      page=data.page;
      query.set("page",page);
      history.replaceState(null,"","?"+query);
      find("#farm-count").textContent=data.total+" result"+(data.total===1?"":"s");
      if (data.items.length) results.replaceChildren(table(data.items));
      else {
        const empty=node("div",null,"box empty-work");
        empty.append(node("h2","No matching records"),button("Clear filters",()=>filters.reset()));
        results.replaceChildren(empty);
      }
      pages.replaceChildren();
      const go=n=>{page=n;load(true);};
      if (page>1) pages.append(button("← Previous",()=>go(page-1)));
      pages.append(node("span","Page "+page+" of "+data.pages));
      if (page<data.pages) pages.append(button("Next →",()=>go(page+1)));
      if (jump) filters.scrollIntoView();
      else if (restore) scrollTo(0,restore);
      restore=0;
      remember();
      if (note.querySelector("button")) note.hidden=true;
    } catch {
      if (!signal.aborted) {
        message("We couldn’t load these records. ",true);
        note.append(button("Retry",()=>load()));
      }
    } finally {
      if (!signal.aborted) {
        results.classList.remove("busy");
        results.inert=pages.inert=false;
        results.removeAttribute("aria-busy");
      }
    }
  }
  window.addEventListener("pagehide",remember);
  window.addEventListener("pageshow",e=>{if(e.persisted) load();});
  refreshList=load;
  load();
}

const proceed=find("#proceed");
function confirmAction(trigger,action,recordId=id,check=version,data=new FormData()) {
  find("#confirmation-title").textContent=trigger.textContent+"?";
  modal.querySelector("p").textContent=section==="orders" && ["rejected","cancelled"].includes(action)?
    "The ordered quantity will return to your stock. This decision is final.":"This change will take effect immediately.";
  if (action==="remove") modal.querySelector("p").textContent="Removing this farm is permanent. Farms with linked records will be kept.";
  const explanation={
    accept:"Accepting prepares an illustrative agreement. Both parties must separately review and accept the final terms.",
    reject:"This declines only this offer. The investor’s other offers are unaffected.",
    terms:"This records your acceptance of the displayed terms. The agreement becomes active only after both parties accept.",
    review:"Submitting for review locks this draft for editing.",
    submit:"Submitting for review locks this draft for editing."
  };
  if (explanation[action]) modal.querySelector("p").textContent=explanation[action];
  proceed.onclick=()=>send(proceed,action,data,recordId,check);
  modal.showModal();
}

let busy=false;
async function send(trigger,action,data,recordId=id,check=version) {
  if (busy) return;
  busy=true;
  trigger.setAttribute("aria-busy","true");
  const buttons=[...root.querySelectorAll("button:not(:disabled)")];
  buttons.forEach(b=>b.disabled=true);
  modal.oncancel=e=>e.preventDefault();
  data.set("csrf",find('.farm-bar [name="csrf"]').value);
  data.set("action",action);
  if (+recordId) {
    data.set("id",recordId);
    data.set("version",check);
  }
  let navigating=false;
  try {
    const res=await fetch(save,{method:"POST",body:data});
    const result=await res.json();
    modal.close();
    if (res.status===409) {
      try { sessionStorage.setItem(storage+":conflict",result.message); }
      catch { alert(result.message); }
      location.reload();
      return;
    }
    if (!res.ok) {
      message(result.message,true);
      const field=editor?.elements.namedItem(result.field);
      if (field) field.parentElement.querySelector("small").textContent=result.message;
      return;
    }
    if (refreshList) {
      message(result.message||"Changes saved.");
      await refreshList();
    } else {
      let url=new URL(result.redirect,location.href);
      if (url.pathname.endsWith("/"+list) && saved) url.search=saved.query;
      navigating=true;
      location.assign(url);
    }
  } catch {
    modal.close();
    message("We couldn’t confirm the result. Reload to check the latest record.",true);
    note.append(link("Reload",location.href));
  } finally {
    if (!navigating) {
      trigger.removeAttribute("aria-busy");
      buttons.forEach(b=>b.disabled=false);
      busy=false;
      modal.oncancel=null;
    }
  }
}
root.addEventListener("click",e=>{
  const action=e.target.closest("[data-decision]");
  if (action) confirmAction(action,action.dataset.decision);
});
if (find("#linked-plans")) {
  const plans=JSON.parse(find("#linked-plans").dataset.plans);
  const {plan_id,farm_id,crop_name,estimated_cost}=editor.elements;
  crop_name.readOnly=estimated_cost.readOnly=true;
  function fillPlan() {
    const plan=plans.find(p=>String(p.plan_id)===plan_id.value);
    farm_id.value=plan?.farm_id??"";
    farm_id.dispatchEvent(new Event("sync"));
    crop_name.value=plan?.crop_name??"";
    estimated_cost.value=plan?.total_estimated_expenses??"";
  }
  plan_id.addEventListener("change",fillPlan);
  farm_id.addEventListener("change",()=>{
    if (plan_id.value) {
      plan_id.value="";
      plan_id.dispatchEvent(new Event("sync"));
      crop_name.value=estimated_cost.value="";
    }
  });
  fillPlan();
}
if (editor) {
  const fields=[...editor.querySelectorAll("input:not([type=hidden]),select,textarea")];
  function validate(field) {
    if (field.name==="planting_date" && editor.elements.expected_harvest_date?.value) {
      validate(editor.elements.expected_harvest_date);
    }
    if (field.name==="expected_harvest_date" && editor.elements.planting_date) {
      field.setCustomValidity(field.value && field.value<editor.elements.planting_date.value?"Harvest cannot precede planting.":"");
    }
    field.parentElement.querySelector("small").textContent=field.validationMessage;
    return field.validity.valid;
  }
  for (const field of fields) {
    for (const type of ["input","change","blur"]) field.addEventListener(type,()=>validate(field));
  }
  editor.onsubmit=e=>{
    e.preventDefault();
    const invalid=fields.filter(f=>!validate(f));
    if (invalid.length) {
      const f=invalid[0];
      (f.hidden?f.nextElementSibling:f).focus();
      return;
    }
    const data=new FormData(editor);
    const trigger=e.submitter||editor.querySelector("button[value]");
    if (trigger.value==="submit" || (section==="plans" && +id)) confirmAction(trigger,trigger.value,id,version,data);
    else send(trigger,trigger.value,data);
  };
}
try {
  const conflict=sessionStorage.getItem(storage+":conflict");
  if (conflict) {
    sessionStorage.removeItem(storage+":conflict");
    message(conflict,true);
  }
} catch {}

const budget=find("#plan-budget");
if (budget) initBudget();

function initBudget() {
  const rows=JSON.parse(budget.dataset.lines);
  for (const line of rows) line.expense_id=Number(line.expense_id);
  const revenue=Math.round(Number(budget.dataset.revenue)*100);
  const dialog=find("#expense-editor"), remove=find("#remove-expense");
  const saveButton=find("#save-expenses"), add=find("#add-expense");
  const changes=new Map();
  const cents=line=>Math.round(Number(line.estimated_amount)*100);
  const total=()=>rows.reduce((sum,line)=>sum+cents(line),0);
  const savedCost=total();
  let current;

  function render() {
    const list=find("#expense-lines");
    list.replaceChildren();
    if (!rows.length) list.append(node("p","No expenses added yet."));
    for (const line of rows) {
      const item=node("div",null,"line actions split");
      const info=node("div");
      info.append(node("strong",line.description),node("div",line.expense_category+" · "+line.expense_date));
      const actions=node("div",null,"actions");
      actions.append(node("strong",price(line.estimated_amount)));
      if (add) actions.append(button("Edit",()=>edit(line)),button("Remove",()=>{
        current=line;
        remove.returnValue="";
        remove.querySelector("p").textContent=line.description+" · "+price(line.estimated_amount);
        remove.showModal();
      },"danger-text"));
      item.append(info,actions);
      list.append(item);
    }
    const cost=total(), max=Math.max(1,cost,revenue);
    find("#projected-revenue").textContent=price(revenue/100);
    find("#projected-cost").textContent=price(cost/100);
    find("#projected-profit").textContent=price((revenue-cost)/100);
    find("#cost-bar").setAttribute("width",300*cost/max);
    find("#revenue-bar").setAttribute("width",300*revenue/max);
    find("#budget-state").textContent=changes.size
      ? "Unsaved preview · Saved expenses "+price(savedCost/100)+" · Saved profit "+price((revenue-savedCost)/100)
      : "Based on saved plan details. Actual results may vary.";
    if (saveButton) {
      saveButton.disabled=!changes.size;
      // A stage change reloads the page and would discard pending expense edits.
      root.querySelectorAll("[data-decision]").forEach(b=>b.disabled=!!changes.size);
      window.removeEventListener("beforeunload",warnUnsaved);
      if (changes.size) window.addEventListener("beforeunload",warnUnsaved);
    }
  }
  function warnUnsaved(event) {
    if (busy) return;
    event.preventDefault();
    event.returnValue=true;
  }
  render();
  if (!add) return;
  const form=dialog.querySelector("form");
  function edit(line) {
    current=line;
    form.reset();
    find("#expense-title").textContent=line?"Edit expense":"Add expense";
    if (line) for (const key of new FormData(form).keys()) form.elements[key].value=line[key];
    form.elements.expense_category.dispatchEvent(new Event("sync"));
    dialog.showModal();
  }
  add.onclick=()=>edit(null);
  find("#expense-cancel").onclick=()=>dialog.close();
  dialog.addEventListener("keydown",e=>{
    if (e.key==="Escape" && e.target.getAttribute("aria-expanded")==="true") e.preventDefault();
  },true);
  dialog.addEventListener("click",e=>{
    if (e.target.closest(".pick-trigger")) e.stopPropagation();
  });
  form.onsubmit=e=>{
    e.preventDefault();
    e.stopPropagation();
    const line=current||{expense_id:0};
    Object.assign(line,Object.fromEntries(new FormData(form)));
    line.description=line.description.trim();
    if (!current) rows.push(line);
    changes.set(line,line);
    dialog.close();
    render();
    saveButton.focus({preventScroll:true});
  };
  remove.querySelector("form").onsubmit=e=>e.stopPropagation();
  remove.onclose=()=>{
    if (remove.returnValue!=="remove") return;
    rows.splice(rows.indexOf(current),1);
    if (current.expense_id) changes.set(current,{expense_id:current.expense_id,remove:true});
    else changes.delete(current);
    render();
    add.focus({preventScroll:true});
  };
  saveButton.onclick=()=>{
    const data=new FormData();
    data.set("changes",JSON.stringify([...changes.values()]));
    data.set("budget_version",budget.dataset.budgetVersion);
    send(saveButton,"expenses",data);
  };
}
