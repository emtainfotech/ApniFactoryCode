<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Auth;
use App\Models\Company;
use App\Models\Customer;
use DB;
use App\Helper\helper;
use App\Models\Profile;
use App\Models\Order;
class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
       public function termconditionpg_onregisterpage()
    {
             $data["data"] = Page::where("slug",'TermsCondition')->first();
             return view('TermsCondition',$data);
       }
     public function helpnoforapp()
    {
        $data = DB::table("profiles")->where("attribute","Whatsapp")->where("viewon","app")->select("value")->first();
        return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$data]);
      
    }
      public function pageslist_forappview()
    {
        $data = Page::whereIn("status", ["Active", "active", "1"])->select("id","name","slug")->get();
        return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>array_values($data->toArray())]);
    }
        public function sellertransections(Request $request)
    {
            //  $data['list']  = DB::table("transections")->where("user_id",Auth::user()->id)->get();
                $data['title'] = 'Transections';
                $sellerUserId = Auth::user()->resolveSellerUserId();
                $query = DB::table("transections")->where("user_id", $sellerUserId);
                        if ($request->filled('from_date')) {
                            $query->where('created_at', '>=', $request->from_date);
                        }
                        if ($request->filled('to_date')) {
                            $query->where('created_at', '<=', $request->to_date);
                        }
                        if ($request->filled('order_no')) {
                            $query->where('order_no', $request->order_no);
                        }
                        if ($request->filled('txn_id')) {
                            $query->where('txnid', $request->txn_id);
                        }
                        if ($request->filled('status')) {
                            $query->where('status', $request->status);
                        }
                         $data['list']  = $query->get(); // Adjust the pagination as needed
                        

                return view('seller.transection',$data);
    }
         public function creditnotes_details(Request $request,$id)
    {  
            $credit = DB::table("wallet")->where("id",$id)->first();
        $order = Order::where("id",$credit->order_id)->first();
            $cartattribut = DB::table("orderdetail")->where("order_id",$order->id)->get();
            $data['title'] = 'Credit Note Details';
            $data['order'] = $order;
            $data['orderdetail'] = $cartattribut;
            $data['profile'] = Profile::where("viewon",'Invoice')->get();
            $sellerUserId = Auth::user()->resolveSellerUserId();
            $data['seller'] = Company::where("user_id", $sellerUserId)->first() ?: Company::where("user_id", $order->user_id)->first();
            $data['buyer'] = Customer::where("id",$order->customer_id)->first();
            $data['track'] = DB::table("order_tracks")->where("order_id",$order->id)->first();
            $data['laststatus'] = DB::table("order_status")->where("order_id",$order->id)->orderby("id","desc")->first();
             $coupon_code = json_decode($data['order']->coupon_code); 
            $data['creditnote']  =$credit;
                return view('seller.creditnotedetail',$data);
    }
       public function creditnotesofseller()
    {
             if (Auth::check() && !Auth::user()->isAdmin()) {
                 return redirect()->route('seller.invoices.index', ['tab' => 'commission']);
             }
             $userId = Auth::user()->id;
             $query = DB::table("wallet");
             if (!Auth::user()->isAdmin()) {
                 $query->where("user_id", $userId);
             }
             $data['list'] = $query->where("credit", ">", 0)->orderBy('id', 'desc')->get();
             $balance = DB::table("wallet")->where("user_id", $userId)->orderby("id","desc")->first();
             if(empty($balance)){$curblnce = 0;}else{$curblnce =$balance->balance;}
                $data['title'] = 'Commission Invoices & Settlements';
                $data['currentbalance'] = $curblnce;
                $data['isAdmin'] = Auth::user()->isAdmin();
                return view('seller.creditnotes',$data);
    }

    public function adminCreditNotesIndex(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Only Admin can manage Commission Invoices & Settlements.');
        }
        $query = DB::table('wallet')
            ->leftJoin('users', 'wallet.user_id', '=', 'users.id')
            ->leftJoin('companies', 'wallet.user_id', '=', 'companies.user_id')
            ->select(
                'wallet.*',
                'users.name as seller_name',
                'users.email as seller_email',
                'companies.name as company_name'
            )
            ->where('wallet.credit', '>', 0)
            ->orderBy('wallet.id', 'desc');

        if ($request->filled('seller')) {
            $sellerSearch = $request->input('seller');
            $query->where(function($q) use ($sellerSearch) {
                $q->where('users.name', 'like', "%{$sellerSearch}%")
                  ->orWhere('companies.name', 'like', "%{$sellerSearch}%")
                  ->orWhere('wallet.orderno', 'like', "%{$sellerSearch}%");
            });
        }

        $list = $query->paginate(20)->withQueryString();

        $totalCreditsCount = DB::table('wallet')->where('credit', '>', 0)->count();
        $totalCreditedAmount = (float) DB::table('wallet')->where('credit', '>', 0)->sum('credit');
        $totalCommissionDeducted = (float) DB::table('wallet')->where('credit', '>', 0)->sum('commission');

        $pendingEligibleCount = DB::table('order_status as os')
            ->join('transections as t', 'os.order_no', '=', 't.order_no')
            ->join('order_tracks as ot', 'os.order_no', '=', 'ot.orderno')
            ->join('orders as o', 'os.order_no', '=', 'o.orderno')
            ->where('os.status', 'delivered')
            ->where('t.status', 'success')
            ->where('ot.status', '1')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('wallet')
                  ->whereColumn('wallet.orderno', 'os.order_no');
            })
            ->count();

        $data = [
            'title' => 'Commission Tax Invoices & Seller Settlements',
            'list' => $list,
            'totalCreditsCount' => $totalCreditsCount,
            'totalCreditedAmount' => $totalCreditedAmount,
            'totalCommissionDeducted' => $totalCommissionDeducted,
            'pendingEligibleCount' => $pendingEligibleCount,
        ];

        return view('admin.creditnotes', $data);
    }

    public function adminGenerateCreditNotes(Request $request)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Only Admin can generate Commission Invoices & Settlement Statements.');
        }
        $result = \App\Console\Commands\ProcessSellerCreditNote::processEligibleCreditNotes();
        if (($result['count'] ?? 0) > 0) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('info', $result['message']);
    }

    public function updateCreditNoteMsg(Request $request, $id)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized.');
        }
        $request->validate([
            'msg' => 'required|string',
        ]);

        \Illuminate\Support\Facades\DB::table('wallet')
            ->where('id', $id)
            ->update([
                'msg' => $request->input('msg'),
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Transaction note updated successfully.');
    }
     
      public function helppageofseller()
    {
             $data['list']  = Profile::where("viewon",'Sellerpanel')->get();
                $data['title'] = 'Help';
                return view('seller.help',$data);
    }
    public function pagesforapp()
    {
        $name=$_GET['name'];
             $data = Page::where("slug",$name)->first();
        return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","name"=>$data->name,"data"=>$data->description]);
    }
      public function sellerview($name)
    {
         $pg = Page::where('user_id', Auth::user()->resolveSellerUserId())->where('slug',$name)->first();
        $data['list'] = $pg;
        if(!empty($pg)){$data['logslist'] = DB::table("logsofpages")->where("page_id",$pg->id)->get();}else{$data['logslist'] = '';}
         $data['title'] = $name;
        return view('seller.page',$data);
    } 
    
    public function addrupdatepage(Request $request)
    {
        $sellerUserId = Auth::user()->resolveSellerUserId();
        $name = Page::where('user_id', $sellerUserId)->where('slug',$request->name)->first();
        if(empty($name)){
            $ary = array("name"=>$request->name,"slug"=>$request->name,"user_id"=>$sellerUserId,"description"=>$request->description,"status"=>"1");
            $id=Page::insertGetId($ary);
            $pgname = $request->name;
        }else{
            $ary = array("description"=>$request->description);
            Page::where("id",$name->id)->update($ary);
            $id = $name->id;
            $pgname = $name->name;
        }
        DB::table("logsofpages")->insert(["page_id"=>$id,"user_id"=>$sellerUserId,"updateon"=>date("Y-m-d"),"pagename"=>$pgname]);
         return back()->withErrors(["Successfully Updated"]);
    }
    
    public function index($pid='')
    {
        if(!empty($pid)){
             $data = Page::where("status","1")->where("id",$pid)->get();
        }else{
        $data = Page::where("status","1")->get();
        }
        return json_encode(["status"=>true,"code"=>100,"msg"=>"Successfully Show","data"=>$data]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function show(Page $page)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function edit(Page $page)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Page $page)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Page  $page
     * @return \Illuminate\Http\Response
     */
    public function destroy(Page $page)
    {
        //
    }
}
