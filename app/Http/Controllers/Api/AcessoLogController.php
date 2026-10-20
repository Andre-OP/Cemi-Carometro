<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AcessoLog;

class AcessoLogController extends Controller
{
    public function index()
    {
      
        $acessos = AcessoLog::latest('data_hora')->paginate(50);
       
        if(auth()->check() && auth()->user()->is_admin){
          
            return $acessos;
        }
        
        $matricula = auth()->user()->matricula;
        $acesso = AcessoLog::where('matricula',$matricula)->latest('data_hora')->paginate(50);
        return $acesso;
        
    }
}