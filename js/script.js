/* =====================================================================
 * BOLIVIA FITNESS - catalogo, carrito y pedidos
 * ---------------------------------------------------------------------
 * El sitio funciona de dos maneras, sin cambiar nada del diseno:
 *
 *   modo "mysql" -> hay PHP y MySQL detras (XAMPP, byet.host, hosting
 *                   propio). El carrito y los pedidos se guardan en la
 *                   base de datos bolivia_fitness.
 *   modo "local" -> no hay servidor PHP (por ejemplo en GitHub Pages).
 *                   El carrito se guarda en el navegador.
 *
 * El modo se detecta solo al cargar la pagina.
 * ===================================================================== */

const products = [
      {id:1,name:"Mancuernas ajustables",category:"Equipamiento",price:280,desc:"Par de mancuernas para entrenamiento en casa.",tag:"Popular",img:"https://images.unsplash.com/photo-1583454110551-21f2fa2afe61?auto=format&fit=crop&w=700&q=80"},
      {id:2,name:"Mat de yoga antideslizante",category:"Equipamiento",price:95,desc:"Superficie cómoda para yoga y estiramientos.",tag:"",img:"https://images.unsplash.com/photo-1592432678016-e910b452f9a2?auto=format&fit=crop&w=700&q=80"},
      {id:3,name:"Botella deportiva",category:"Equipamiento",price:65,desc:"Botella reutilizable para hidratarte al entrenar.",tag:"",img:"https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=700&q=80"},
      {id:4,name:"Whey Protein",category:"Suplementos",price:320,desc:"Proteína en polvo para complementar tu nutrición.",tag:"Destacado",img:"https://images.unsplash.com/photo-1593095948071-474c5cc2989d?auto=format&fit=crop&w=700&q=80"},
      {id:5,name:"Creatina monohidratada",category:"Suplementos",price:185,desc:"Suplemento deportivo en presentación práctica.",tag:"",img:"https://images.unsplash.com/photo-1579722821273-0f6c7d44362f?auto=format&fit=crop&w=700&q=80"},
      {id:6,name:"Camiseta training",category:"Ropa deportiva",price:110,desc:"Camiseta ligera y cómoda para tus rutinas.",tag:"Nuevo",img:"https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=700&q=80"},
      {id:7,name:"Guantes de gimnasio",category:"Equipamiento",price:75,desc:"Agarre cómodo y protección durante tus ejercicios.",tag:"",img:"https://images.unsplash.com/photo-1584735935682-2f2b69dff9d2?auto=format&fit=crop&w=700&q=80"},
      {id:8,name:"Short deportivo",category:"Ropa deportiva",price:125,desc:"Diseño versátil para entrenar con libertad.",tag:"",img:"https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=700&q=80"}
    ];
    let cart = JSON.parse(localStorage.getItem("bf_cart") || "[]");

    /* ---------- capa de datos: MySQL cuando esta disponible ---------- */
    const BD = {
      modo: "local",
      base: "api/",
      token: localStorage.getItem("bf_token") || "",

      activa(){ return this.modo === "mysql" },

      async pedir(archivo, opciones){
        const r = await fetch(this.base + archivo, opciones);
        if(!r.ok) throw new Error("HTTP " + r.status);
        const d = await r.json();
        if(!d.ok) throw new Error(d.error || "Error del servidor");
        return d;
      },

      // Busca el backend PHP. Si responde, pasa a modo mysql.
      async conectar(){
        try{
          const d = await this.pedir("productos.php");
          if(Array.isArray(d.productos) && d.productos.length){
            products.length = 0;
            d.productos.forEach(p => products.push(p));
          }
          this.modo = "mysql";
          await this.sincronizar();
        }catch(e){
          this.modo = "local";
        }
      },

      // Trae el carrito del servidor y lo copia a la variable cart
      async sincronizar(){
        const d = await this.pedir("carrito.php?token=" + encodeURIComponent(this.token));
        this.guardarToken(d.token);
        cart = d.items.map(i => ({id:i.id, qty:i.qty}));
      },

      async accion(accion, producto_id, cantidad){
        const d = await this.pedir("carrito.php", {
          method:"POST",
          headers:{"Content-Type":"application/json"},
          body: JSON.stringify({token:this.token, accion, producto_id, cantidad})
        });
        this.guardarToken(d.token);
        cart = d.items.map(i => ({id:i.id, qty:i.qty}));
      },

      async registrarPedido(datos){
        return this.pedir("pedido.php", {
          method:"POST",
          headers:{"Content-Type":"application/json"},
          body: JSON.stringify(Object.assign({token:this.token}, datos))
        });
      },

      guardarToken(t){
        if(t && t !== this.token){ this.token = t; localStorage.setItem("bf_token", t) }
      }
    };

    const money = n => "Bs " + n.toLocaleString("es-BO",{minimumFractionDigits:2,maximumFractionDigits:2});
    function saveCart(){if(!BD.activa())localStorage.setItem("bf_cart",JSON.stringify(cart));updateCart()}
    function renderProducts(){
      const q=document.getElementById("searchInput").value.toLowerCase();
      const cat=document.getElementById("categoryFilter").value;
      const sort=document.getElementById("sortFilter").value;
      let list=products.filter(p=>(cat==="Todos"||p.category===cat)&&(p.name.toLowerCase().includes(q)||p.desc.toLowerCase().includes(q)));
      if(sort==="low")list.sort((a,b)=>a.price-b.price);if(sort==="high")list.sort((a,b)=>b.price-a.price);
      document.getElementById("productsGrid").innerHTML=list.length?list.map(p=>`
        <article class="product"><div class="product-img"><img src="${p.img}" alt="${p.name}" loading="lazy">${p.tag?`<span class="tag">${p.tag}</span>`:""}</div>
        <div class="product-info"><div class="category-label">${p.category}</div><h3>${p.name}</h3><div class="product-desc">${p.desc}</div>
        <div class="product-bottom"><span class="price">${money(p.price)}</span><button class="add" onclick="addToCart(${p.id})">＋ AGREGAR</button></div></div></article>`).join(""):'<p class="muted">No encontramos productos con esa búsqueda.</p>';
    }
    function setCategory(c){document.getElementById("categoryFilter").value=c;renderProducts()}
    async function addToCart(id){
      if(BD.activa()){
        try{ await BD.accion("agregar",id,1); updateCart(); showToast("Producto agregado al carrito"); return }
        catch(e){ BD.modo="local" }
      }
      let item=cart.find(x=>x.id===id);if(item)item.qty++;else cart.push({id,qty:1});saveCart();showToast("Producto agregado al carrito")
    }
    function updateCart(){
      const count=cart.reduce((s,x)=>s+x.qty,0),total=cart.reduce((s,x)=>s+products.find(p=>p.id===x.id).price*x.qty,0);
      document.getElementById("cartCount").textContent=count;document.getElementById("cartTitleCount").textContent=`(${count})`;document.getElementById("cartTotal").textContent=money(total);
      const host=document.getElementById("cartItems");
      if(!cart.length){host.innerHTML='<div class="empty"><b>Tu carrito está vacío</b>Agrega productos para comenzar tu compra.</div>';document.getElementById("checkoutButton").disabled=true;document.getElementById("checkoutButton").style.opacity=".5"}
      else{document.getElementById("checkoutButton").disabled=false;document.getElementById("checkoutButton").style.opacity="1";host.innerHTML=cart.map(x=>{let p=products.find(a=>a.id===x.id);return `<div class="cart-item"><img src="${p.img}" alt=""><div><h4>${p.name}</h4><small>${money(p.price)} c/u</small><div class="qty"><button onclick="changeQty(${p.id},-1)">−</button><b>${x.qty}</b><button onclick="changeQty(${p.id},1)">＋</button></div></div><div style="text-align:right"><b style="font-size:12px">${money(p.price*x.qty)}</b><br><button class="remove" onclick="removeItem(${p.id})">Eliminar</button></div></div>`}).join("")}
    }
    async function changeQty(id,d){
      if(BD.activa()){
        try{ await BD.accion("cambiar",id,d); updateCart(); return }
        catch(e){ BD.modo="local" }
      }
      let x=cart.find(a=>a.id===id);if(x){x.qty+=d;if(x.qty<=0)cart=cart.filter(a=>a.id!==id);saveCart()}
    }
    async function removeItem(id){
      if(BD.activa()){
        try{ await BD.accion("eliminar",id,0); updateCart(); return }
        catch(e){ BD.modo="local" }
      }
      cart=cart.filter(a=>a.id!==id);saveCart()
    }
    function openCart(){document.getElementById("cartPanel").classList.add("open");document.getElementById("overlay").classList.add("open")}
    function closeCart(){document.getElementById("cartPanel").classList.remove("open");document.getElementById("overlay").classList.remove("open")}
    function openCheckout(){if(!cart.length)return;closeCart();let total=cart.reduce((s,x)=>s+products.find(p=>p.id===x.id).price*x.qty,0);document.getElementById("orderSummary").innerHTML=cart.map(x=>{let p=products.find(a=>a.id===x.id);return `${x.qty} × ${p.name} — ${money(p.price*x.qty)}`}).join("<br>")+`<hr><b>Total: ${money(total)}</b>`;document.getElementById("checkoutModal").classList.add("show")}
    function closeCheckout(){document.getElementById("checkoutModal").classList.remove("show")}

    // Pantalla de confirmacion (identica en los dos modos)
    function mostrarConfirmacion(orderId, cliente, ciudad, total, pago){
      document.getElementById("checkoutContent").innerHTML=`<div class="success"><div class="check">✓</div><div class="eyebrow">Pedido registrado</div><h2>¡GRACIAS POR TU COMPRA!</h2><p class="muted">Tu pedido <b>${orderId}</b> fue registrado correctamente en esta demostración.</p><div class="order-summary" style="text-align:left"><b>Cliente:</b> ${cliente}<br><b>Entrega:</b> ${ciudad}<br><b>Total:</b> ${money(total)}<br><b>Pago:</b> ${pago}</div><p class="muted">Este sitio es una demostración académica. Para recibir pagos reales se debe conectar una pasarela de pago y configurar los datos oficiales del negocio.</p><button class="btn-primary" onclick="finishOrder()">VOLVER A LA TIENDA</button></div>`;
    }

    document.getElementById("checkoutForm").addEventListener("submit", async e=>{
      e.preventDefault();if(!cart.length)return;
      const campos={
        nombre:document.getElementById("name").value,
        celular:document.getElementById("phone").value,
        email:document.getElementById("email").value,
        direccion:document.getElementById("address").value,
        ciudad:document.getElementById("city").value,
        forma_pago:document.getElementById("payment").value,
        nota:document.getElementById("notes").value
      };

      /* --- modo MySQL: el pedido se guarda en la base de datos --- */
      if(BD.activa()){
        try{
          const r=await BD.registrarPedido(campos);
          mostrarConfirmacion(r.codigo,r.cliente,r.ciudad,r.total,r.pago);
          cart=[];updateCart();
          return;
        }catch(err){
          showToast("No se pudo guardar el pedido: "+err.message);
          return;
        }
      }

      /* --- modo local: el pedido se guarda en el navegador --- */
      const orderId="BF-"+Date.now().toString().slice(-6);
      const details={id:orderId,date:new Date().toLocaleString("es-BO"),customer:campos.nombre,phone:campos.celular,email:campos.email,address:campos.direccion,city:campos.ciudad,payment:campos.forma_pago,notes:campos.nota,items:cart.map(x=>({...x,product:products.find(p=>p.id===x.id).name,price:products.find(p=>p.id===x.id).price})),total:cart.reduce((s,x)=>s+products.find(p=>p.id===x.id).price*x.qty,0)};
      let orders=JSON.parse(localStorage.getItem("bf_orders")||"[]");orders.push(details);localStorage.setItem("bf_orders",JSON.stringify(orders));
      mostrarConfirmacion(orderId,details.customer,details.city,details.total,details.payment);
      cart=[];saveCart();
    });
    function finishOrder(){closeCheckout();location.reload()}
    let toastTimer;function showToast(msg){let t=document.getElementById("toast");t.textContent=msg;t.classList.add("show");clearTimeout(toastTimer);toastTimer=setTimeout(()=>t.classList.remove("show"),2200)}

    // Arranque: primero intenta MySQL, si no hay, sigue en modo local
    renderProducts();updateCart();
    BD.conectar().then(()=>{renderProducts();updateCart()});
