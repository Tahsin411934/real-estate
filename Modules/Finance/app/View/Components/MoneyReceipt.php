<?php
namespace Modules\Finance\View\Components;
use Illuminate\View\Component;
use Illuminate\View\View;
class MoneyReceipt extends Component
{
    public function __construct(public object $receipt) {}
    public function render(): View { return view('finance::components.money-receipt'); }
}
