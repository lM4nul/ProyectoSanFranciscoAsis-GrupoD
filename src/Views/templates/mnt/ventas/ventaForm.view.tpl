<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="ventacod" value="{{ventacod}}" />
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="usercod">Código de Usuario</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="number" name="usercod" value="{{usercod}}"
                id="usercod" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="ventafch">Fecha de la venta</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="datetime-local" name="ventafch" value="{{ventafch}}"
                id="ventafch" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="ventatotal">Total (calculado desde el detalle)</label>
            <input {{totalReadOnly}} class="col-12 col-m-7 col-l-8" type="number" step="0.01" name="ventatotal" value="{{ventatotal}}"
                id="ventatotal" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="ventaest">Estado (PEN=Pendiente, PAG=Pagada, ANU=Anulada)</label>
            <select {{disabled}} class="col-12 col-m-7 col-l-8" name="ventaest" id="ventaest">
                <option value="PEN" {{if penSelected}}selected{{endif penSelected}}>PEN - Pendiente</option>
                <option value="PAG" {{if pagSelected}}selected{{endif pagSelected}}>PAG - Pagada</option>
                <option value="ANU" {{if anuSelected}}selected{{endif anuSelected}}>ANU - Anulada</option>
            </select>
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="ventapagoref">Referencia de pago</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="ventapagoref" value="{{ventapagoref}}"
                id="ventapagoref" />
        </div>
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="ventadsc">Descripción</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="ventadsc" value="{{ventadsc}}"
                id="ventadsc" />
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
            document.querySelector("#btnCancelar").addEventListener("click", (e)=>{
                e.preventDefault();
                e.stopPropagation();
                window.location.assign("index.php?page=Mnt-Ventas-VentaList");
            });
        });
    </script>
</section>
