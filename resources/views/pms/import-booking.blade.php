@extends('pms.layouts.app')
@section('content')
<section class="section">
    <div class="container-fluid">
      
            <div class="title">
                <div class="row gx-2 align-items-center">
                    <div class="col">
                        <h1 class="fs-5 mb-0">Import Booking</h1>
                    </div>
                    
                </div>
            </div>
       
        
       
            <form method="post" action="{{ route('pms.import.booking.from.file.save') }}" enctype="multipart/form-data">
                @csrf
               
                <div class="content-box p-3">
                    <div class="form-box">
                        <div class="row">
                            
                            <div class="col-md-4">
                                <div class="form-field">
                                    <label for="code">Old Ru Property ID <sup>*</sup></label>
                                    <input type="text" name="old_ru_property_id" id="old_ru_property_id" value="{{old('old_ru_property_id')}}" class="form-control  @error('old_ru_property_id') is-invalid @enderror" >
                                </div>
                            </div>
                           
                        </div>
                        
                        <div class="row">
                            
                            <div class="col-md-4">
                                <div class="form-field">
                                    <label for="code">New Ru Property ID <sup>*</sup></label>
                                    <input type="text" name="new_ru_property_id" id="new_ru_property_id" value="{{old('new_ru_property_id')}}" class="form-control  @error('new_ru_property_id') is-invalid @enderror" >
                                </div>
                            </div>
                           
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-field">
                                    <label for="code">File <sup>*</sup></label>
                                    <input type="file" name="file" id="file" value="" class="form-control  @error('file') is-invalid @enderror" >
                                </div>
                            </div>
                           
                        </div>
                    </div>
    
                    <div class="table-footer pt-3">
                        <div class="row align-items-center">
                            <div class="col-12">
                                <button type="submit" class="btn btn-save btn-primary">SUBMIT</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
      
    </div>
</section>
@endsection

