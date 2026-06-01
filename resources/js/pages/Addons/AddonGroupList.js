import React, {useState, useEffect} from 'react';
import {withRouter} from "react-router-dom";
import {
  Banner,
  Button,
  Card,
  DataTable
} from "@shopify/polaris";
import Link from "../../components/Link";
import {showConfirm, showMessage} from "../../utils";

function AddonGroupList({api}) {
  const [groups, setGroups] = useState([]);

  useEffect(() => {
    fetchGroups();
  }, []);

  const fetchGroups = () => {
    api.get(`/api/addon-groups`, (err, res) => {
      if (!err) {
        setGroups(res);
      } else {
        showMessage('Error', 'Getting add on groups failed', 'error');
      }
    });
  };

  const columnContentTypes = [
    'text',
    'text',
    'text',
    'text',
    'text',
  ];
  const tableHeading = [
    'Add Ons Group Name',
    '# of Products',
    'Created At',
    'Last Modified At',
    'Action',
  ];

  const skeleton = (<Card sectioned>
    <Banner title="Add Ons Groups">
      <p>Add ons groups list is empty.</p>
    </Banner>
  </Card>);

  const removeGroup = (id) => {
    showConfirm('Are you sure?', '', () => {
      api.delete(`/api/addon-groups/${id}`, (err, res) => {
        if (!err) {
          setGroups(groups.filter(group => group.id !== id));
          showMessage('Success', res.message, 'success');
        } else {
          showMessage('Error', res.error, 'error');
        }
      });
    });
  };

  const getRows = () => {
    return groups.map(item => {
      return [
        <Link url={`/a/addons/${item.id}/edit`}>{item.name}</Link>,
        item.quantity,
        item.created_at,
        item.updated_at,
        <Button plain destructive onClick={() => removeGroup(item.id)}>Delete</Button>
      ];
    })
  };

  return (
    <div className="addon-groups">
      <div className="addon-groups__controls">
        <Link url="/a/addons/create"><Button>+ Add On Group</Button></Link>
      </div>
      <Card>
        {groups.length ? (<DataTable
          columnContentTypes={columnContentTypes}
          headings={tableHeading}
          rows={getRows()}
        />) : skeleton}
      </Card>
    </div>
  );
}

export default withRouter(AddonGroupList);
