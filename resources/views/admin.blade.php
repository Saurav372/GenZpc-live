<!doctype html>
<html lang="en">
  <head><base href="/panel/"><script>
const savedPanel={{ Js::from($snapshot) }};
let revision={{ $revision }}, pendingSave=Promise.resolve();
function syncAdmin(state, catalog){
 pendingSave=pendingSave.then(async()=>{
 const r=await fetch('/admin/save',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({state,catalog,revision})});
 if(!r.ok)throw Error();
 revision=(await r.json()).revision;
 }).catch(()=>{alert('Changes could not be saved. Reload the panel before editing.');throw Error()});
}
</script>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>GENZPC • Admin</title>
    <script>
      document.documentElement.dataset.theme =
        localStorage.getItem('genzpc-admin-theme') === 'dark' ? 'dark' : 'light';
    </script>
    <link rel="stylesheet" href="admin.css" />
    <link rel="icon" href="assets/logo.svg" />
  </head>
  <body>
    <a href="/account" style="position:fixed;right:16px;bottom:12px;z-index:50;background:#ffce32;color:black;padding:8px 16px;border-radius:8px">Website inbox & account</a><aside></aside>
    <div id="shade" data-act="menu"></div>
    <div class="shell">
      <header></header>
      <main></main>
    </div>
    <dialog></dialog>
    <div id="toast" role="status"></div>
    <script src="catalog.js"></script>
    <script src="decisions.js"></script>
    <script src="admin.js"></script>
    <script src="modules.js"></script>
    <script src="operations.js"></script>
    <script src="commerce.js"></script>
    <script src="files.js"></script>
    <script src="compat.js"></script>
    <script src="builder-admin.js"></script>
    <script src="start.js"></script>
  </body>
</html>

