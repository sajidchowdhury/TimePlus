<?php 


class ReportCustomerDuePlate {


	private $mess ; 
	public function __construct($mess = 'New')
	{
		$this->mess = $mess ; 
	}


	public function SetupForm(){ 
    


        $content =  '';
          $csrfToken = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');


        $content .=  ' <div class="row">
          <!-- left column -->
          <div class="col-md-12">
            <!-- general form elements -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Entry Table</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form role="form" action="" method="get"><input type="hidden" id="report_csrf_token" value="__REPORT_CSRF_TOKEN__">

                <div class="card-body">
                <div class="row">

                          <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="report_type">Report Type</label>
                                        <select name="report_type" id="report_type" required class="form-control select2" onchange="ReportWiseData(this.value);" style="width: 100%;">
                          <option value="">-- Select -- </option>
                          <option data-custom="Need-Two-Date" value="Date-Wise-Collection" >    Collection  </option>
                          <option data-custom="Need-Single-Date" value="Due-Summery" > Current Due  </option>
                          <option data-custom="Need-Two-Date" value="Customer-Wise" >  Customer Wise Due </option>
                                            
                                           
                                        </select>
                                    </div>
                                </div>





                  
                      <div class="col-md-6" id="load-report-content"></div>
                      <div class="col-md-6" id="load-date-content"></div>
                      <input type="hidden" id="report_name" name="report_name" value="Customer Due Report">


                  
                  


                  
                 
                  
                </div>
                </div>
                <!-- /.card-body -->

                <div class="card-footer">
        <button type="button" id="searchReport" class="btn btn-primary">Search</button>
                </div>
              </form>
            </div>
            <!-- /.card -->


          </div>
          <!--/.col (left) -->
        </div>
        <!-- /.row -->

       
            <div class="row"><div class="col-md-12"><div id="load_data"></div></div></div>
            <!-- /.card-body -->
       
      ';


$content = str_replace("__REPORT_CSRF_TOKEN__", $csrfToken, $content);

print $content;


    }





}