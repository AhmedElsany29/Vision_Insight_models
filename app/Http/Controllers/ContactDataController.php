<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ContactDataController extends Controller
{
        public function index() 
        {
    $contact = Contact::all();
            return view("admin.contactdata",compact("contact"));
        }
        public function destroy($id)
        {
            $contact = Contact::find($id);
    
            if ($contact) {
                $contact->delete();
                return redirect('/contactdata')->with('success', 'User deleted successfully.');
            } else {
                return redirect('/contactdata')->with('error', 'User not found.');
            }
        }
}
