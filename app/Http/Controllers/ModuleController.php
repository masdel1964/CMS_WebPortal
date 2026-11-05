<?php

namespace App\Http\Controllers;

use App\Models\PortalModule;
use App\Services\Modules\ModuleCatalog;
use App\Services\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/** Le azioni sono ulteriormente protette dal middleware admin sulle rotte Supervisor. */
class ModuleController extends Controller
{
    public function index(ModuleCatalog $catalog)
    {
        $packages=$catalog->all();
        $packageErrors=$catalog->errors();
        $modules=PortalModule::orderBy('name')->get()->keyBy('code');
        $operations=DB::table('portal_module_updates as u')->join('portal_modules as m','m.id','=','u.module_id')->orderByDesc('u.id')->select('u.*','m.name as module_name')->paginate(20);
        return view('modules.index',compact('packages','modules','operations','packageErrors'));
    }

    public function action(Request $request, string $code, ModuleManager $manager)
    {
        $data=$request->validate(['operation'=>['required',Rule::in(['install','update','enable','disable','check'])]]);
        try {
            match($data['operation']) {
                'install','update'=>$manager->apply($code,$data['operation'],$request->user()->id),
                'enable'=>$manager->toggle($code,true,$request->user()->id),
                'disable'=>$manager->toggle($code,false,$request->user()->id),
                'check'=>$manager->check($code),
            };
            return back()->with('status','Operazione sul modulo completata.');
        } catch(Throwable $e) {
            report($e);
            return back()->withErrors(['module'=>$e->getMessage()]);
        }
    }
}
