<section class="depth-1 py-4 px-4">
    <h2>{{modeDsc}}</h2>
</section>
<section class="depth-2 grid">
    <form class="col-12 col-m-8 offset-m-2 col-l-6 offset-l-3"
        action="{{action}}" method="post">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        {{if showCode}}
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="catcod">Código de Categoría</label>
            <input {{codeReadonly}} class="col-12 col-m-7 col-l-8" type="text" name="catcod" value="{{catcod}}"
                id="catcod" placeholder="Ej: ANAL, ANTIB, VIT" />
        </div>
        {{endif showCode}}
        <div class="row my-3">
            <label class="col-12 col-m-5 col-l-4" for="catnombre">Nombre</label>
            <input {{readonly}} class="col-12 col-m-7 col-l-8" type="text" name="catnombre" value="{{catnombre}}"
                id="catnombre" />
        </div>
        <div class="row my-3 flex-end">
            {{if showGuardar}}
            <button class="col-12 col-m-2 primary" type="submit">Guardar</button>&nbsp;
            {{endif showGuardar}}
            <button class="col-12 col-m-2" type="button" id="btnCancelar">Volver</button>
        </div>
    </form>
    <script>
        document.addEventListener("DOMContentLoaded", ()=>{
            document.querySelector("#btnCancelar").addEventListener("click", (e)=>{
                e.preventDefault();
                e.stopPropagation();
                window.location.assign("index.php?page=Mnt-Categorias-CategoriaList");
            });
        });
    </script>
</section>
