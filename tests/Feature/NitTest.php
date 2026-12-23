<?php
namespace Tests\Feature;

use App\Nit;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NitTest extends TestCase
{
    public function test_consulta()
    {
        config(['consulta'=>['usuario'=>'demo','clave'=>'demo','cliente'=>2,'contrato'=>3]]);
        Http::fake(['*'=>Http::sequence()->push(['resultado'=>[['error'=>0]],'datos'=>[['nit'=>'1234567K','nombre'=>'PRUEBA','estado'=>'ACTIVO']]])->push(['resultado'=>[['error'=>1]]])]);
        $this->assertSame('PRUEBA',app(Nit::class)->consultar('1234567-k'));
        Http::assertSent(fn ($r)=>$r['parametros']['pn_nit']==='1234567K' && $r['parametros']['pn_empresa']===1);
        $this->expectException(\RuntimeException::class);
        app(Nit::class)->consultar('1234567K');
    }
}
