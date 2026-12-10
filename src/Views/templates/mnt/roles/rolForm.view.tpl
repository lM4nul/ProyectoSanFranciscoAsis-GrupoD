<section class="role-panel depth-1" aria-labelledby="role-title">
    <div class="role-panel-heading">
        <h1 id="role-title">{{titulo}}</h1>
        <a class="store-button store-button-secondary" href="index.php?page=Mnt-Roles-RolList"><span aria-hidden="true">←</span> Volver a roles</a>
    </div>

    {{if error}}<p class="role-error" role="alert">{{error}}</p>{{endif error}}
    <form class="role-form" method="post" action="index.php?page=Mnt-Roles-RolForm">
        <input type="hidden" name="xsftoken" value="{{xsftoken}}" />
        <input type="hidden" name="mode" value="{{mode}}" />

        <div class="role-fields">
            <div class="role-field">
                <label for="rolescod">Código</label>
                <input type="text" id="rolescod" name="rolescod" value="{{rolescod}}" readonly />
                {{if esNuevo}}<small>Se genera a partir de la descripción.</small>{{endif esNuevo}}
            </div>
            <div class="role-field">
                <label for="rolesdsc">Descripción</label>
                <input type="text" id="rolesdsc" name="rolesdsc" value="{{rolesdsc}}" {{if soloLectura}}readonly{{endif soloLectura}} required />
            </div>
            <div class="role-field">
                <label for="rolesest">Estado</label>
                <select id="rolesest" name="rolesest" {{if soloLectura}}disabled{{endif soloLectura}}>
                    {{foreach estados}}
                    <option value="{{cod}}" {{selectedAttr}}>{{dsc}}</option>
                    {{endfor estados}}
                </select>
            </div>
        </div>

        <section class="role-permissions" aria-labelledby="role-permissions-title">
            <h2 id="role-permissions-title">Permisos del rol</h2>
            {{ifnot hayFunciones}}<p>No hay permisos disponibles.</p>{{endifnot hayFunciones}}
            <div class="role-permission-grid">
                {{foreach grupos}}
                <fieldset class="role-permission-group">
                    <legend>{{nombre}}</legend>
                    {{foreach funciones}}
                    <label class="role-permission">
                        <input type="checkbox" name="funciones[]" value="{{fncod}}" {{checkedAttr}} {{if ~soloLectura}}disabled{{endif ~soloLectura}} />
                        <span>{{fndsc}}</span>
                    </label>
                    {{endfor funciones}}
                </fieldset>
                {{endfor grupos}}
            </div>
        </section>

        {{if showGuardar}}
        <div class="role-actions"><button type="submit">Guardar cambios</button></div>
        {{endif showGuardar}}
    </form>
</section>
