<section class="depth-1">
    <h2>{{if mode}}{{mode}}{{endif mode}} - Rol</h2>
    {{if error}}<p>{{error}}</p>{{endif error}}
    <form class="grid" method="post" action="index.php?page=Mnt-Roles-RolForm">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <input type="hidden" name="mode" value="{{mode}}" />

        <label for="rolescod">Código</label>
        <input type="text" id="rolescod" name="rolescod" value="{{rolescod}}" {{if mode=="INS"}}readonly{{endif mode}} required />
        {{if mode=="INS"}}<small>Se generará automáticamente a partir de la descripción</small>{{endif mode}}

        <label for="rolesdsc">Descripción</label>
        <input type="text" id="rolesdsc" name="rolesdsc" value="{{rolesdsc}}" required />

        <label for="rolesest">Estado</label>
        <select id="rolesest" name="rolesest">
            {{foreach estados}}
            <option value="{{cod}}" {{selectedAttr}}>{{dsc}}</option>
            {{endfor estados}}
        </select>

        <fieldset>
            <legend>Funciones</legend>
            {{foreach funciones}}
            <label>
                <input type="checkbox" name="funciones[]" value="{{fncod}}" {{checkedAttr}} />
                {{fntyp}} - {{fndsc}}
            </label>
            {{endfor funciones}}
        </fieldset>

        {{if showGuardar}}
        <button type="submit">Guardar</button>
        {{endif showGuardar}}
        <a href="index.php?page=Mnt-Roles-RolList">Volver</a>
    </form>
</section>
