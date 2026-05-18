import sys
import json
import os

# Add user site-packages to path in case web server runs as a different user
user_site_packages = r'C:\Users\Warden\AppData\Roaming\Python\Python314\site-packages'
if os.path.exists(user_site_packages) and user_site_packages not in sys.path:
    sys.path.append(user_site_packages)

from openpyxl import Workbook

def export_to_excel(json_data, output_path):
    try:
        # Load the data
        data = json.loads(json_data)
        
        if not isinstance(data, list):
            return False, "Data must be a list of objects"
            
        # Create a Workbook
        wb = Workbook()
        ws = wb.active
        ws.title = "Report"
        
        if len(data) > 0:
            # Write headers
            headers = list(data[0].keys())
            ws.append(headers)
            
            # Write data rows
            for item in data:
                row = [item.get(h, "") for h in headers]
                ws.append(row)
        else:
            ws.append(["No Data Found"])
        
        # Ensure the directory exists
        dir_name = os.path.dirname(output_path)
        if dir_name:
            os.makedirs(dir_name, exist_ok=True)
        
        # Save the file
        wb.save(output_path)
        return True, "Export successful"
    except Exception as e:
        return False, str(e)

if __name__ == "__main__":
    if len(sys.argv) < 3:
        print(json.dumps({"success": False, "message": "Usage: python export_excel.py <json_string> <output_path>"}))
        sys.exit(1)
        
    json_input_path = sys.argv[1]
    output_excel_path = sys.argv[2]
    
    try:
        with open(json_input_path, 'r', encoding='utf-8') as f:
            json_content = f.read()
            
        success, message = export_to_excel(json_content, output_excel_path)
        print(json.dumps({"success": success, "message": message}))
    except Exception as e:
        print(json.dumps({"success": False, "message": str(e)}))
