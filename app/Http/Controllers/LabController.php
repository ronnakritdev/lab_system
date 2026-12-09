<?php
namespace App\Http\Controllers;

use App\Models\Lab;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LabController extends Controller
{
    public function home()
    {
        return view('home', ['labs' => Lab::orderBy('id')->get()]);
    }

    public function show(Lab $lab)
    {
        $lab->load('admins');
        return view('labs.show', compact('lab'));
    }

    public function edit(Lab $lab)
    {
        $this->authorizeLab($lab->id);
        return view('labs.edit', compact('lab'));
    }

    public function update(Request $request, Lab $lab)
    {
        $this->authorizeLab($lab->id);

        $data = $request->validate([
            'name'            => 'required|string|max:150',
            'location'        => 'nullable|string|max:150',
            'objective'       => 'nullable|string|max:5000',
            'research_topics' => 'nullable|string|max:5000',
            'cover_image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'detail_image'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        foreach (['cover_image', 'detail_image'] as $field) {
            unset($data[$field]);
            if ($request->hasFile($field)) {
                if ($lab->$field && ! str_starts_with($lab->$field, 'images/')) {
                    Storage::disk('public')->delete($lab->$field); // ลบรูปเก่าที่เคยอัปโหลด
                }
                $data[$field] = $request->file($field)->store('labs', 'public');
            }
        }

        $lab->update($data);

        return redirect()->route('labs.show', $lab)->with('success', 'บันทึกข้อมูลห้องแล็บแล้ว');
    }
}
