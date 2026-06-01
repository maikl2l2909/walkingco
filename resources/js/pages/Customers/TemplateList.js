import React, {useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {Card, Spinner, DataTable, Link} from "@shopify/polaris";
import {showMessage} from "../../utils";

/**
 *
 * @param api
 * @returns {*}
 * @constructor
 */
function TemplateList({api}) {
  const
    page = 1,
    columnTypes = ['text', 'text', 'text', 'text', 'text'],
    columnHeaders = ['Name', 'Subject', 'Type', 'Last updated at', 'Action'],
    [templates, setTemplates] = useState([]),

    fetchTemplates = (page) => {
      setTemplates([[<Spinner accessibilityLabel="Template is loading" size="small" color="inkLightest"/>]])
      api.get(`/api/templates/?page=${page}`, (err, res) => {
        if (!err) {
          let templates = [];
          res.forEach(template => {
            const
              {id, name, subject, type, updated_at} = template,
              editLink = <Link url={`/a/templates/${id}`}>edit</Link>
            templates.push([name, subject, type, updated_at, editLink]);
          })
          setTemplates(templates);
        } else {
          showMessage('Error', 'Templates was not found', 'error');
        }
      });
    };

  useEffect(() => {
    fetchTemplates(page);
  }, [page]);

  return (
    <Card>
      <DataTable
        columnContentTypes={columnTypes}
        headings={columnHeaders}
        rows={templates}
      />
    </Card>
  );
}

export default withRouter(TemplateList);