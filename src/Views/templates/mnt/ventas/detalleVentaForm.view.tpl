<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="detallecod" value="{{detallecod}}" />
        <input type="hidden" name="ventacod" value="{{ventacod}}" />
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="prodcod">Producto</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="prodcod" id="prodcod">
                <option value="0">-- Seleccione un producto --</option>
                {{foreach productos}}
                <option value="{{prodcod}}" data-stock="{{prodstock}}" {{if selected}}selected{{endif selected}}>{{prodnombre}}</option>
                {{endfor productos}}
            </select>
        </div>
        <div class="row my-3">
            <span class="col-12 col-m-7 offset-m-5 col-l-8 offset-l-4" id="stockInfo"></span>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="detallenombre">Nombre en el detalle</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="detallenombre" value="{{detallenombre}}"
                id="detallenombre" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="detallecantidad">Cantidad</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" min="1" name="detallecantidad" value="{{detallecantidad}}"
                id="detallecantidad" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="detalleprecio">Precio</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" step="0.01" name="detalleprecio" value="{{detalleprecio}}"
                id="detalleprecio" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="detallesubtotal">Subtotal</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" step="0.01" name="detallesubtotal" value="{{detallesubtotal}}"
                id="detallesubtotal" />
        </div>
        <div class="row my-3 flex-end">
            {{if showGuardar}}
            <button class="col-12 col-m-2 primary" type="submit">Guardar</button>&nbsp;
            {{endif showGuardar}}
            <button class="col-12 col-m-2" id="btnCancelar">Cancelar</button>
        </div>
    </form>
    <script>
        document.addEventListener("DOMContentLoaded", ()=>{
            const prodcod = document.querySelector("#prodcod");
            const nombre = document.querySelector("#detallenombre");
            const cantidad = document.querySelector("#detallecantidad");
            const precio = document.querySelector("#detalleprecio");
            const subtotal = document.querySelector("#detallesubtotal");
            const stockInfo = document.querySelector("#stockInfo");
            const otrasCantidad = {{otrasCantidad}};
            const actualizarStock = ()=>{
                const option = prodcod.options[prodcod.selectedIndex];
                if (!option || option.value === "0") {
                    stockInfo.textContent = "";
                    return;
                }
                const stock = parseInt(option.getAttribute("data-stock") || "0", 10);
                const disponible = stock - otrasCantidad;
                stockInfo.textContent = "Disponible: " + disponible + " unidades (stock " + stock + ")";
            };
            const calcular = ()=>{
                const c = parseFloat(cantidad.value || "0");
                const p = parseFloat(precio.value || "0");
                subtotal.value = (c * p).toFixed(2);
            };
            prodcod.addEventListener("change", (e)=>{
                const option = e.target.options[e.target.selectedIndex];
                nombre.value = option.value !== "0" ? option.text : "";
                actualizarStock();
                calcular();
            });
            cantidad.addEventListener("input", calcular);
            precio.addEventListener("input", calcular);
            actualizarStock();
            document.querySelector("#btnCancelar").addEventListener("click", (e)=>{
                e.preventDefault();
                e.stopPropagation();
                window.location.assign("index.php?page=Mnt-Ventas-DetalleVentaList&ventacod={{ventacod}}");
            });
        });
    </script>
</section>
